<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Pure filtering and introspection helpers over cached Firebird table/field/charset metadata.
 */
final class TableSchemaFilter
{
    /** @var array<string, string> */
    private const PRIVILEGE_MAP = [
        'S' => 'select',
        'I' => 'insert',
        'U' => 'update',
        'D' => 'delete',
        'R' => 'reference',
    ];

    /**
     * Filter cached table/view descriptors according to role restrictions
     * ('noviews', 'views', 'owner', 'select', 'insert', 'update', 'delete', 'reference').
     *
     * @param array<string, mixed> $tables
     * @param list<string> $restrictions
     * @return list<string>
     */
    public static function filterTables(array $tables, string $user, array $restrictions = []): array
    {
        $result = [];
        foreach ($tables as $tableName => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $isView = !empty($meta['is_view']);
            if (in_array('noviews', $restrictions, true) && $isView) {
                continue;
            }
            if (in_array('views', $restrictions, true) && !$isView) {
                continue;
            }

            if ($user !== 'SYSDBA') {
                $owner = (string) ($meta['owner'] ?? '');
                if (in_array('owner', $restrictions, true) && $user !== $owner) {
                    continue;
                }

                $privileges = is_array($meta['privileges'] ?? null) ? $meta['privileges'] : [];
                foreach (self::PRIVILEGE_MAP as $code => $restrictionName) {
                    if (
                        in_array($restrictionName, $restrictions, true)
                        && !in_array($code, $privileges, true)
                        && $user !== $owner
                    ) {
                        continue 2;
                    }
                }
            }

            $result[] = (string) $tableName;
        }

        return $result;
    }

    /**
     * Extract column names for a table from the cached $s_fields map.
     *
     * @param array<string, mixed> $fieldsByTable
     * @return list<string>
     */
    public static function columnNames(array $fieldsByTable, string $table): array
    {
        $tableFields = $fieldsByTable[$table] ?? null;
        if (!is_array($tableFields)) {
            return [];
        }

        $columns = [];
        foreach ($tableFields as $field) {
            if (is_array($field) && isset($field['name']) && is_scalar($field['name'])) {
                $columns[] = (string) $field['name'];
            }
        }

        return $columns;
    }

    /**
     * Return true when any column in $table has type BLOB.
     *
     * @param array<string, mixed> $fieldsByTable
     */
    public static function hasBlobColumn(array $fieldsByTable, string $table): bool
    {
        $tableFields = $fieldsByTable[$table] ?? null;
        if (!is_array($tableFields)) {
            return false;
        }

        foreach ($tableFields as $field) {
            if (is_array($field) && ($field['type'] ?? '') === 'BLOB') {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract character set names from cached $s_charsets or fall back to presets.
     *
     * @param array<int|string, mixed> $charsets
     * @param list<string> $fallback
     * @return list<string>
     */
    public static function charsetNames(array $charsets, array $fallback = []): array
    {
        if ($charsets === []) {
            return $fallback;
        }

        $names = [];
        foreach ($charsets as $cs) {
            if (is_array($cs) && isset($cs['name']) && is_scalar($cs['name'])) {
                $names[] = (string) $cs['name'];
            }
        }

        return $names;
    }

    /**
     * Extract sorted collation names across all cached character sets.
     *
     * @param array<int|string, mixed> $charsets
     * @return list<string>
     */
    public static function collationNames(array $charsets): array
    {
        $names = [];
        foreach ($charsets as $cs) {
            if (!is_array($cs) || !is_array($cs['collations'] ?? null)) {
                continue;
            }
            foreach ($cs['collations'] as $collation) {
                if (is_scalar($collation)) {
                    $names[] = (string) $collation;
                }
            }
        }
        sort($names, SORT_STRING);

        return $names;
    }
}
