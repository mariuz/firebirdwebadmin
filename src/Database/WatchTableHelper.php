<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure Watch Table column selection, pagination, key-clause, and SELECT query helpers.
 */
final class WatchTableHelper
{
    /**
     * Return all column names for a table's field metadata list.
     *
     * @param list<array<string, mixed>> $fields
     * @return list<string>
     */
    public static function allColumns(array $fields): array
    {
        $columns = [];
        foreach ($fields as $field) {
            if (isset($field['name']) && is_string($field['name']) && $field['name'] !== '') {
                $columns[] = $field['name'];
            }
        }

        return $columns;
    }

    /**
     * Return column names of all BLOB fields for default "BLOB as link" display.
     *
     * @param list<array<string, mixed>> $fields
     * @return list<string>
     */
    public static function blobLinkColumns(array $fields): array
    {
        $blinks = [];
        foreach ($fields as $field) {
            if (
                ($field['type'] ?? '') === 'BLOB'
                && isset($field['name'])
                && is_string($field['name'])
                && $field['name'] !== ''
            ) {
                $blinks[] = $field['name'];
            }
        }

        return $blinks;
    }

    /**
     * Default BLOB rendering mode ('text' for subtype 1, 'hex' otherwise).
     *
     * @param list<array<string, mixed>> $fields
     * @return array<string, string>
     */
    public static function defaultBlobModes(array $fields): array
    {
        $modes = [];
        foreach ($fields as $field) {
            if (
                ($field['type'] ?? '') === 'BLOB'
                && isset($field['name'])
                && is_string($field['name'])
                && $field['name'] !== ''
            ) {
                $modes[$field['name']] = (isset($field['stype']) && (int) $field['stype'] === 1) ? 'text' : 'hex';
            }
        }

        return $modes;
    }

    /**
     * Map selected column names to their Firebird field types.
     *
     * @param list<array<string, mixed>> $fields
     * @param list<string>               $selectedCols
     * @return array<string, string>
     */
    public static function columnTypes(array $fields, array $selectedCols): array
    {
        $types = [];
        foreach ($fields as $field) {
            $name = is_string($field['name'] ?? null) ? $field['name'] : '';
            if ($name !== '' && in_array($name, $selectedCols, true)) {
                $types[$name] = is_string($field['type'] ?? null) ? $field['type'] : '';
            }
        }

        return $types;
    }

    /**
     * Build a WHERE clause matching the primary/unique key columns of a fetched row.
     *
     * @param list<array<string, mixed>> $fields
     * @param array<string, mixed>       $rowValues
     */
    public static function buildKeyWhereClause(array $fields, array $rowValues, int $dialect = 3): string
    {
        $clauses = [];
        foreach ($fields as $field) {
            if (empty($field['primary']) && empty($field['unique'])) {
                continue;
            }
            $name = is_string($field['name'] ?? null) ? $field['name'] : '';
            if ($name === '') {
                continue;
            }
            $quoted = Identifiers::quote($name, $dialect);
            if ($quoted === false) {
                continue;
            }
            $rawVal = $rowValues[$name] ?? '';
            $strVal = is_scalar($rawVal) ? (string) $rawVal : '';

            $fieldType = is_string($field['type'] ?? null) ? $field['type'] : '';
            $valueExpr = FirebirdMetadata::isNumericType($fieldType)
                ? $strVal
                : "'" . Identifiers::escapeString($strVal) . "'";

            $clauses[] = $quoted . '=' . $valueExpr;
        }

        if ($clauses === []) {
            return '';
        }

        return 'WHERE ' . implode(' AND ', $clauses);
    }

    /**
     * Build a paginated SELECT ... ROWS start TO end query for Watch Table display.
     *
     * @param list<string> $selectedCols
     * @param list<string> $validCols
     */
    public static function buildSelectQuery(
        string $table,
        array $selectedCols,
        array $validCols,
        string $condition,
        string $order,
        string $direction,
        int $start,
        int $rows,
        int $dialect = 3
    ): string {
        $quotedTable = Identifiers::quote($table, $dialect);
        if ($quotedTable === false) {
            return '';
        }

        $safeCols = array_values(array_intersect($selectedCols, $validCols));
        if ($safeCols === []) {
            return '';
        }

        $quotedCols = [];
        foreach ($safeCols as $col) {
            $quotedCol = Identifiers::quote($col, $dialect);
            if ($quotedCol === false) {
                return '';
            }
            $quotedCols[] = $quotedCol;
        }

        $sql = 'SELECT ' . implode(',', $quotedCols) . ' FROM ' . $quotedTable;
        if ($condition !== '') {
            $sql .= ' WHERE ' . $condition;
        }

        if ($order !== '' && in_array($order, $validCols, true)) {
            $quotedOrder = Identifiers::quote($order, $dialect);
            if ($quotedOrder !== false) {
                $sql .= ' ORDER BY ' . $quotedOrder . ' ' . Identifiers::sanitizeOrderDir($direction);
            }
        }

        $safeStart = max(1, $start);
        $safeRows = max(1, $rows);
        $sql .= ' ROWS ' . $safeStart . ' TO ' . ($safeStart + $safeRows - 1);

        return $sql;
    }

    /**
     * Compute clamped pagination boundaries and navigation flags.
     *
     * @return array{start: int, end: int, hasPrev: bool, hasNext: bool, lastStart: int}
     */
    public static function computePagination(int $start, int $rows, int $rowCount): array
    {
        $safeRows = max(1, $rows);
        $safeCount = max(0, $rowCount);
        $clampedStart = $safeCount < $start ? $safeCount : $start;
        if ($safeCount > 0 && $clampedStart < 1) {
            $clampedStart = 1;
        }

        $end = ($clampedStart + $safeRows >= $safeCount) ? $safeCount : ($clampedStart + $safeRows - 1);
        $hasPrev = $clampedStart > 1;
        $hasNext = $safeCount >= ($clampedStart + $safeRows);
        $lastStart = $safeCount > 0
            ? (int) (floor(($safeCount - 1) / $safeRows) * $safeRows + 1)
            : 1;

        return [
            'start' => $clampedStart,
            'end' => $end,
            'hasPrev' => $hasPrev,
            'hasNext' => $hasNext,
            'lastStart' => $lastStart,
        ];
    }

    /**
     * Check whether a table has at least one primary or unique key column.
     *
     * @param list<array<string, mixed>> $fields
     */
    public static function hasPrimaryOrUniqueKey(array $fields): bool
    {
        foreach ($fields as $field) {
            if (!empty($field['primary']) || !empty($field['unique'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ensure all primary-key columns are included in the selected Watch Table columns.
     *
     * @param list<array<string, mixed>> $fields
     * @param list<string>               $selectedCols
     * @return array{columns: list<string>, added: bool}
     */
    public static function ensurePrimaryKeyColumns(array $fields, array $selectedCols): array
    {
        $columns = $selectedCols;
        $added = false;

        foreach ($fields as $field) {
            $name = is_string($field['name'] ?? null) ? $field['name'] : '';
            if (
                $name !== ''
                && isset($field['primary'])
                && $field['primary'] === 'Yes'
                && !in_array($name, $columns, true)
            ) {
                $columns[] = $name;
                $added = true;
            }
        }

        return [
            'columns' => $columns,
            'added' => $added,
        ];
    }

    /**
     * Compute the new 1-indexed start offset for Watch Table paging navigation.
     */
    public static function applyNavigation(int $currentStart, int $rowsPerPage, string $go): int
    {
        $safeRows = max(1, $rowsPerPage);

        return match ($go) {
            'start' => 1,
            'prev' => max(1, $currentStart - $safeRows),
            'next' => max(1, $currentStart + $safeRows),
            default => max(1, (int) $go),
        };
    }

    /**
     * Compute updated Watch Table sort state when a column header link is clicked.
     *
     * @param list<string> $validCols
     * @return array{order: string, direction: string, start: int, changed: bool}
     */
    public static function toggleSort(string $currentOrder, string $currentDir, string $requestedCol, array $validCols, int $currentStart): array
    {
        if (!in_array($requestedCol, $validCols, true)) {
            return [
                'order' => $currentOrder,
                'direction' => $currentDir,
                'start' => $currentStart,
                'changed' => false,
            ];
        }

        if ($currentOrder === $requestedCol) {
            $nextDir = strtoupper($currentDir) === 'ASC' ? 'DESC' : 'ASC';
        } else {
            $nextDir = 'ASC';
        }

        return [
            'order' => $requestedCol,
            'direction' => $nextDir,
            'start' => 1,
            'changed' => true,
        ];
    }
}
