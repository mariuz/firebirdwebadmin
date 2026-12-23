<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure CSV & SQL export formatting, query building, and dump header helpers.
 */
final class ExportFormatter
{
    public static function csvValue(
        mixed $value,
        bool $isNumeric,
        string $encloseType,
        string $encloseChar,
        string $escapeChar,
        string $replaceNull,
        string $fieldTerminator
    ): string {
        if ($value === null) {
            $strVal = $replaceNull;
        } else {
            $strVal = is_scalar($value) ? (string) $value : '';
            if (!$isNumeric) {
                $sanitized = CsvSanitizer::sanitizeFormula($strVal);
                $strVal = is_scalar($sanitized) ? (string) $sanitized : '';
            }
        }

        if ($encloseChar !== '') {
            $strVal = str_replace($encloseChar, $escapeChar . $encloseChar, $strVal);
        }

        if ($encloseType === 'all' || !$isNumeric) {
            $strVal = $encloseChar . $strVal . $encloseChar;
        }

        return $strVal . $fieldTerminator;
    }

    public static function csvLine(string $line, string $fieldTerminator, string $lineTerminator): string
    {
        if ($fieldTerminator !== '' && str_ends_with($line, $fieldTerminator)) {
            $line = substr($line, 0, -strlen($fieldTerminator));
        }

        return $line . $lineTerminator;
    }

    /**
     * @param list<string> $columns
     */
    public static function sqlColumnsClause(array $columns, bool $includeNames, bool $quoteNames): string
    {
        if (!$includeNames || $columns === []) {
            return '';
        }

        if (!$quoteNames) {
            return '(' . implode(', ', $columns) . ')';
        }

        $quoted = array_map(
            static fn (string $col): string => '"' . str_replace('"', '""', $col) . '"',
            $columns
        );

        return '(' . implode(', ', $quoted) . ')';
    }

    /**
     * Build a single SQL INSERT statement from already-prepared cell values.
     *
     * @param list<mixed> $values
     * @param list<bool>  $isNumericFlags
     */
    public static function sqlInsertStatement(
        string $targetTable,
        string $columnsClause,
        array $values,
        array $isNumericFlags,
        string $replaceNull,
        string $lineEnding
    ): string {
        $formatted = [];
        foreach ($values as $idx => $value) {
            if ($value === null) {
                $formatted[] = $replaceNull;
                continue;
            }

            $strVal = is_scalar($value) ? (string) $value : '';
            if (!empty($isNumericFlags[$idx])) {
                $formatted[] = $strVal;
            } else {
                $formatted[] = "'" . Identifiers::escapeString($strVal) . "'";
            }
        }

        return 'INSERT INTO ' . $targetTable . ' ' . $columnsClause . ' VALUES (' . implode(', ', $formatted) . ');' . $lineEnding;
    }

    /**
     * Build the SQL dump header comments.
     *
     * @param array<string, mixed> $source
     */
    public static function sqlExportHeader(
        string $version,
        string $host,
        string $database,
        array $source,
        string $lineEnding,
        ?string $timestamp = null
    ): string {
        $dbStr = $host === '' ? $database : $host . ':' . $database;
        $generated = $timestamp ?? date('Y-m-d H:i:s');

        $info = '-- FirebirdWebAdmin ' . $version . ' - SQL-Dump' . $lineEnding
            . '-- Dump generated: ' . $generated . $lineEnding
            . '--' . $lineEnding
            . '-- Database: ' . $dbStr . $lineEnding;

        $option = is_string($source['option'] ?? null) ? $source['option'] : '';
        switch ($option) {
            case 'table':
                $table = is_string($source['table'] ?? null) ? $source['table'] : '';
                $info .= '-- Source:   data from table ' . $table . $lineEnding . $lineEnding;
                break;

            case 'db':
                $dbtables = is_array($source['dbtables'] ?? null) ? $source['dbtables'] : [];
                $start = 'Source:   data from tables ';
                $info .= '-- ' . $start;
                $pad = str_repeat(' ', strlen($start));
                $count = 0;
                foreach ($dbtables as $table) {
                    if (!is_string($table)) {
                        continue;
                    }
                    if ($count > 0) {
                        $info .= $lineEnding . '-- ' . $pad;
                    }
                    $info .= $table;
                    ++$count;
                }
                $info .= $lineEnding . $lineEnding;
                break;

            case 'query':
                $query = is_string($source['query'] ?? null) ? $source['query'] : '';
                $commentedQuery = str_replace(["\r\n", "\r", "\n"], $lineEnding . '-- ', $query);
                $info .= '-- Source:    data from query ' . $lineEnding
                    . '--' . $lineEnding
                    . '-- ' . $commentedQuery . $lineEnding . $lineEnding;
                break;
        }

        return $info;
    }

    /**
     * Build a quoted SELECT query for exporting rows from a single table.
     *
     * @param list<array<string, mixed>> $fields
     * @return array{query: string, skippedBinaryBlobs: bool}
     */
    public static function buildTableSelectQuery(
        string $table,
        array $fields,
        string $format,
        bool $ignoreBlobs,
        bool $includeComputed,
        int $dialect = 3
    ): array {
        $columns = [];
        $skippedBinaryBlobs = false;

        foreach ($fields as $field) {
            $type = is_string($field['type'] ?? null) ? $field['type'] : '';
            if ($type === 'BLOB') {
                if ($ignoreBlobs) {
                    continue;
                }
                if (!isset($field['stype']) || (int) $field['stype'] !== 1) {
                    $skippedBinaryBlobs = true;
                    continue;
                }
            }

            if ($format === 'sql' && !empty($field['comp']) && !$includeComputed) {
                continue;
            }

            $name = is_string($field['name'] ?? null) ? $field['name'] : '';
            if ($name !== '') {
                $columns[] = $name;
            }
        }

        if ($columns === []) {
            return ['query' => '', 'skippedBinaryBlobs' => $skippedBinaryBlobs];
        }

        $quotedTable = Identifiers::quote($table, $dialect);
        if ($quotedTable === false) {
            return ['query' => '', 'skippedBinaryBlobs' => $skippedBinaryBlobs];
        }

        $quotedCols = [];
        foreach ($columns as $col) {
            $quotedCol = Identifiers::quote($col, $dialect);
            if ($quotedCol === false) {
                return ['query' => '', 'skippedBinaryBlobs' => $skippedBinaryBlobs];
            }
            $quotedCols[] = $quotedCol;
        }

        return [
            'query' => 'SELECT ' . implode(',', $quotedCols) . ' FROM ' . $quotedTable,
            'skippedBinaryBlobs' => $skippedBinaryBlobs,
        ];
    }

    /**
     * Compute the default export download filename for an export configuration.
     *
     * @param array<string, mixed> $export
     */
    public static function formatExportFilename(array $export, string $database, ?int $timestamp = null): string
    {
        $source = is_array($export['source'] ?? null) ? $export['source'] : [];
        if (($source['option'] ?? '') === 'query') {
            return 'query.csv';
        }

        $target = is_array($export['target'] ?? null) ? $export['target'] : [];
        $pattern = is_string($target['filename'] ?? null) ? $target['filename'] : '';
        $table = is_string($source['table'] ?? null) ? $source['table'] : '';

        return ExportConfig::replacePlaceholders($pattern, $database, $table, $timestamp) . '.csv';
    }
}
