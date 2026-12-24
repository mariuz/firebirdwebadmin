<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure Firebird system-table query builder, BLOB-link metadata, and edit-row
 * scalar value normalization helpers.
 */
final class SystemTableHelper
{
    /**
     * Definitions for text BLOB columns and identifying index columns on Firebird system tables.
     *
     * @return array<string, array{columns: list<string>, indices: list<string>}>
     */
    public static function textBlobDefinitions(): array
    {
        return [
            'RDB$CHARACTER_SETS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$CHARACTER_SET_NAME'],
            ],
            'RDB$COLLATIONS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$COLLATION_NAME'],
            ],
            'RDB$DATABASE' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$RELATION_ID'],
            ],
            'RDB$EXCEPTIONS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$EXCEPTION_NAME'],
            ],
            'RDB$FIELDS' => [
                'columns' => ['RDB$VALIDATION_SOURCE', 'RDB$COMPUTED_SOURCE', 'RDB$DEFAULT_SOURCE', 'RDB$DESCRIPTION'],
                'indices' => ['RDB$FIELD_NAME'],
            ],
            'RDB$FILTERS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$FUNCTION_NAME'],
            ],
            'RDB$FUNCTIONS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$FUNCTION_NAME'],
            ],
            'RDB$INDICES' => [
                'columns' => ['RDB$DESCRIPTION', 'RDB$EXPRESSION_SOURCE'],
                'indices' => ['RDB$INDEX_NAME'],
            ],
            'RDB$PROCEDURE_PARAMETERS' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$PROCEDURE_NAME', 'RDB$PARAMETER_NAME'],
            ],
            'RDB$PROCEDURES' => [
                'columns' => ['RDB$DESCRIPTION', 'RDB$PROCEDURE_SOURCE'],
                'indices' => ['RDB$PROCEDURE_NAME'],
            ],
            'RDB$RELATION_FIELDS' => [
                'columns' => ['RDB$DESCRIPTION', 'RDB$DEFAULT_SOURCE'],
                'indices' => ['RDB$FIELD_SOURCE', 'RDB$RELATION_NAME'],
            ],
            'RDB$RELATIONS' => [
                'columns' => ['RDB$VIEW_SOURCE', 'RDB$DESCRIPTION'],
                'indices' => ['RDB$RELATION_ID'],
            ],
            'RDB$SECURITY_CLASSES' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$SECURITY_CLASS'],
            ],
            'RDB$TRIGGERS' => [
                'columns' => ['RDB$DESCRIPTION', 'RDB$TRIGGER_SOURCE'],
                'indices' => ['RDB$TRIGGER_NAME'],
            ],
            'RDB$TYPES' => [
                'columns' => ['RDB$DESCRIPTION'],
                'indices' => ['RDB$TYPE_NAME'],
            ],
        ];
    }

    /**
     * Build a parameterized SELECT query for a validated Firebird system table.
     *
     * @param list<string>          $validFields
     * @param array<string, string> $columnTypes
     * @return array{sql: string, params: list<string>}
     */
    public static function buildSelectQuery(
        string $table,
        array $validFields,
        bool $includeSystemData,
        string $filterField,
        string $filterValue,
        array $columnTypes,
        string $order,
        string $direction
    ): array {
        if ($validFields === []) {
            return ['sql' => '', 'params' => []];
        }

        $sql = 'SELECT * FROM ' . $table;
        $params = [];

        if (!$includeSystemData) {
            $firstField = $validFields[0];
            $sql .= ' WHERE ' . $firstField . " NOT LIKE 'RDB\$%'"
                . ' AND ' . $firstField . " NOT LIKE 'TMP\$%'";
        }

        if ($filterField !== '' && in_array($filterField, $validFields, true)) {
            $sql .= $includeSystemData ? ' WHERE ' : ' AND ';
            if ($filterValue === '') {
                $sql .= $filterField . ' IS NULL';
            } elseif ($filterValue === 'BLOB' && ($columnTypes[$filterField] ?? '') === 'BLOB') {
                $sql .= $filterField . ' IS NOT NULL';
            } else {
                $sql .= $filterField . '=?';
                $params[] = $filterValue;
            }
        }

        if ($order !== '' && in_array($order, $validFields, true)) {
            $sql .= ' ORDER BY ' . $order . ' ' . Identifiers::sanitizeOrderDir($direction);
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * Build an escaped WHERE clause for opening a system-table text BLOB in showblob.php.
     *
     * @param list<string>         $indices
     * @param array<string, mixed> $rowValues
     */
    public static function buildBlobWhereClause(array $indices, array $rowValues): string
    {
        if ($indices === []) {
            return '';
        }

        $parts = [];
        foreach ($indices as $idxCol) {
            $raw = $rowValues[$idxCol] ?? '';
            $strVal = is_scalar($raw) ? (string) $raw : '';
            $parts[] = $idxCol . "='" . Identifiers::escapeString($strVal) . "'";
        }

        return 'WHERE ' . implode(' AND ', $parts);
    }

    /**
     * Normalize a non-BLOB form scalar value for INSERT/UPDATE binding without
     * treating '0' as NULL or triggering PHP 8 strlen(null) deprecations.
     */
    public static function normalizeScalarEditValue(mixed $value, string $type, bool $notNull): mixed
    {
        $strVal = is_scalar($value) ? (string) $value : '';

        switch ($type) {
            case 'CHARACTER':
            case 'VARCHAR':
            case 'DATE':
            case 'TIME':
            case 'TIMESTAMP':
                return (!$notNull && $strVal === '') ? null : $strVal;

            default:
                if ($strVal === '') {
                    return null;
                }

                return $strVal;
        }
    }
}
