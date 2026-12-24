<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Builds column-aligned parameterized INSERT plans and normalizes rows for CSV import.
 */
final class CsvImportPlanner
{
    /**
     * Build a parameterized INSERT plan skipping binary BLOBs and computed columns,
     * with blobIndices and nullableIndices aligned to the included column positions.
     *
     * @param list<array<string, mixed>> $fields
     * @return array{sql: string, columnCount: int, blobIndices: list<int>, nullableIndices: list<int>}|null
     */
    public static function buildPlan(
        string $table,
        array $fields,
        bool $importEmptyAsNull,
        int $dialect = 3
    ): ?array {
        $qTable = Identifiers::quote($table, $dialect);
        if ($qTable === false) {
            return null;
        }

        $colNames = [];
        $blobIndices = [];
        $nullableIndices = [];
        $pos = 0;

        foreach ($fields as $field) {
            $type = is_string($field['type'] ?? null) ? $field['type'] : '';
            $stype = isset($field['stype']) && is_numeric($field['stype']) ? (int) $field['stype'] : 0;
            if (($type === 'BLOB' && $stype !== 1) || (($field['comp'] ?? '') === 'Yes')) {
                continue;
            }

            $qCol = Identifiers::quote($field['name'] ?? '', $dialect);
            if ($qCol === false) {
                return null;
            }
            $colNames[] = $qCol;

            if ($type === 'BLOB') {
                $blobIndices[] = $pos;
            }
            if ($importEmptyAsNull && empty($field['notnull'])) {
                $nullableIndices[] = $pos;
            }
            ++$pos;
        }

        if ($colNames === []) {
            return null;
        }

        $placeholders = implode(', ', array_fill(0, count($colNames), '?'));

        return [
            'sql' => 'INSERT INTO ' . $qTable . '(' . implode(', ', $colNames) . ') VALUES (' . $placeholders . ')',
            'columnCount' => count($colNames),
            'blobIndices' => $blobIndices,
            'nullableIndices' => $nullableIndices,
        ];
    }

    /**
     * Normalize a parsed fgetcsv() row to match the expected column count and NULL rules.
     * Returns null for blank/empty lines.
     *
     * @param list<string|null> $rawRow
     * @param list<int>         $nullableIndices
     * @return list<string|null>|null
     */
    public static function prepareRow(array $rawRow, int $columnCount, array $nullableIndices): ?array
    {
        if ($rawRow === [] || (count($rawRow) === 1 && ($rawRow[0] === null || trim($rawRow[0]) === ''))) {
            return null;
        }

        $row = [];
        for ($i = 0; $i < $columnCount; ++$i) {
            $val = $rawRow[$i] ?? '';
            if (in_array($i, $nullableIndices, true) && ($val === null || $val === '')) {
                $row[] = null;
            } else {
                $row[] = $val;
            }
        }

        return $row;
    }
}
