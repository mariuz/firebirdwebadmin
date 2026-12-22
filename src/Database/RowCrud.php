<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;
use FirebirdWebAdmin\Security\WhereParser;

/**
 * Parameterized SQL CRUD builders and formatting helpers for Firebird rows,
 * field defaults, and object dependencies.
 */
final class RowCrud
{
    /**
     * Build a validated, parameterized UPDATE SQL statement.
     *
     * @param list<string> $cols
     * @param list<string> $allowedCols
     * @return array{sql: string, whereParams: list<string>, error: string}
     */
    public static function buildUpdateStatement(
        string $table,
        array $cols,
        string $condition,
        array $allowedCols = [],
        int $dialect = 3,
    ): array {
        $quotedTable = Identifiers::quote($table, $dialect);
        if ($quotedTable === false) {
            return ['sql' => '', 'whereParams' => [], 'error' => 'Invalid table name'];
        }

        $parsedWhere = WhereParser::parse($condition, $allowedCols, $dialect);
        if ($parsedWhere === false) {
            return ['sql' => '', 'whereParams' => [], 'error' => 'Invalid WHERE condition'];
        }

        if ($cols === []) {
            return ['sql' => '', 'whereParams' => [], 'error' => 'Invalid column name'];
        }

        $setParts = [];
        foreach ($cols as $col) {
            $quotedCol = Identifiers::quote($col, $dialect);
            if ($quotedCol === false || ($allowedCols !== [] && !in_array($col, $allowedCols, true))) {
                return ['sql' => '', 'whereParams' => [], 'error' => 'Invalid column name'];
            }
            $setParts[] = $quotedCol . '=?';
        }

        return [
            'sql' => 'UPDATE ' . $quotedTable . ' SET ' . implode(', ', $setParts) . ' WHERE ' . $parsedWhere['sql'],
            'whereParams' => $parsedWhere['params'],
            'error' => '',
        ];
    }

    /**
     * Build a validated, parameterized INSERT SQL statement.
     *
     * @param list<string> $cols
     * @param list<string> $allowedCols
     * @return array{sql: string, error: string}
     */
    public static function buildInsertStatement(
        string $table,
        array $cols,
        int $valueCount,
        array $allowedCols = [],
        int $dialect = 3,
    ): array {
        $quotedTable = Identifiers::quote($table, $dialect);
        if ($quotedTable === false) {
            return ['sql' => '', 'error' => 'Invalid table name'];
        }

        if ($cols === [] || $valueCount <= 0) {
            return ['sql' => '', 'error' => 'Invalid column name'];
        }

        $quotedCols = [];
        foreach ($cols as $col) {
            $quotedCol = Identifiers::quote($col, $dialect);
            if ($quotedCol === false || ($allowedCols !== [] && !in_array($col, $allowedCols, true))) {
                return ['sql' => '', 'error' => 'Invalid column name'];
            }
            $quotedCols[] = $quotedCol;
        }

        $placeholders = implode(', ', array_fill(0, $valueCount, '?'));

        return [
            'sql' => 'INSERT INTO ' . $quotedTable . ' (' . implode(', ', $quotedCols) . ') VALUES (' . $placeholders . ')',
            'error' => '',
        ];
    }

    /**
     * Extract a literal default value from a Firebird RDB$DEFAULT_SOURCE string.
     */
    public static function extractFieldDefault(string $defaultSource): string
    {
        if (preg_match("/DEFAULT\s+'?(([^']*)|(\d*))'?/", $defaultSource, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /**
     * Format an object dependency list as escaped HTML lines.
     *
     * @param list<array{type: string, name: string}> $dependencies
     */
    public static function formatDependenciesHtml(array $dependencies): string
    {
        $str = '<br>';
        foreach ($dependencies as $dep) {
            $str .= Charset::escapeHtml($dep['type']) . ' : ' . Charset::escapeHtml($dep['name']) . "<br>\n";
        }

        return $str;
    }
}
