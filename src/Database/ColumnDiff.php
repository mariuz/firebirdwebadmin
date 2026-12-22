<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Core\RequestInput;

/**
 * Parses posted table/domain column definitions and detects datatype or foreign-key changes.
 */
final class ColumnDiff
{
    /** @var list<string> */
    private const DATATYPE_KEYS = ['type', 'size', 'charset', 'prec', 'scale', 'stype', 'segsize'];

    /** @var list<string> */
    private const FK_KEYS = ['fk_name', 'on_update', 'on_delete', 'fk_table', 'fk_column'];

    /**
     * Extract datatype fields from a posted column/domain form.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    public static function parseDatatypeFromPost(array $post, int|string $idx): array
    {
        $s = (string) $idx;

        return [
            'name' => strtoupper(RequestInput::getString('cd_def_name' . $s, 'POST', '', $post)),
            'type' => isset($post['cd_def_type' . $s]) && is_scalar($post['cd_def_type' . $s]) ? (string) $post['cd_def_type' . $s] : '',
            'size' => trim(isset($post['cd_def_size' . $s]) && is_scalar($post['cd_def_size' . $s]) ? (string) $post['cd_def_size' . $s] : ''),
            'charset' => isset($post['cd_def_charset' . $s]) && is_scalar($post['cd_def_charset' . $s]) ? (string) $post['cd_def_charset' . $s] : '',
            'collate' => isset($post['cd_def_collate' . $s]) ? $post['cd_def_collate' . $s] : null,
            'prec' => trim(isset($post['cd_def_prec' . $s]) && is_scalar($post['cd_def_prec' . $s]) ? (string) $post['cd_def_prec' . $s] : ''),
            'scale' => trim(isset($post['cd_def_scale' . $s]) && is_scalar($post['cd_def_scale' . $s]) ? (string) $post['cd_def_scale' . $s] : ''),
            'stype' => trim(isset($post['cd_def_stype' . $s]) && is_scalar($post['cd_def_stype' . $s]) ? (string) $post['cd_def_stype' . $s] : ''),
            'segsize' => trim(isset($post['cd_def_segsize' . $s]) && is_scalar($post['cd_def_segsize' . $s]) ? (string) $post['cd_def_segsize' . $s] : ''),
            'default' => RequestInput::get('cd_def_default', 'POST', $post),
            'check' => RequestInput::get('cd_def_check', 'POST', $post),
            'notnull' => isset($post['cd_def_notnull']),
        ];
    }

    /**
     * Extract full column definition (datatype + constraints + FK + drop flags) from POST data.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    public static function parseColumnDefFromPost(array $post, int|string $idx): array
    {
        $s = (string) $idx;
        $coldef = self::parseDatatypeFromPost($post, $idx);
        $coldef['comp'] = $post['cd_def_comp' . $s] ?? null;
        $coldef['domain'] = !empty($post['cd_def_domain' . $s]) ? $post['cd_def_domain' . $s] : null;
        $coldef['default'] = RequestInput::get('cd_def_default' . $s, 'POST', $post);
        $coldef['check'] = RequestInput::get('cd_def_check' . $s, 'POST', $post);
        $coldef['notnull'] = !empty($post['cd_def_notnull' . $s]) ? $post['cd_def_notnull' . $s] : null;
        $coldef['unique'] = !empty($post['cd_def_unique' . $s]) ? $post['cd_def_unique' . $s] : null;
        $coldef['primary'] = !empty($post['cd_def_primary' . $s]) ? $post['cd_def_primary' . $s] : null;
        $coldef['fk_name'] = !empty($post['cd_def_fk_name_' . $s]) ? $post['cd_def_fk_name_' . $s] : null;
        $coldef['fk_table'] = !empty($post['cd_def_fk_table_' . $s]) ? $post['cd_def_fk_table_' . $s] : null;
        $coldef['fk_column'] = !empty($post['cd_def_fk_col_' . $s]) ? $post['cd_def_fk_col_' . $s] : null;
        $coldef['on_update'] = !empty($post['cd_def_ou_' . $s]) ? $post['cd_def_ou_' . $s] : null;
        $coldef['on_delete'] = !empty($post['cd_def_od_' . $s]) ? $post['cd_def_od_' . $s] : null;

        if ($s === 'mod') {
            $coldef['fk_del'] = isset($post['cd_def_fk_del_mod']);
            $coldef['pk_del'] = isset($post['cd_def_pk_del_mod']);
            $coldef['uq_del'] = isset($post['cd_def_uq_del_mod']);
        }

        return $coldef;
    }

    /**
     * Return true when any datatype attribute differs between old and new definitions.
     *
     * @param array<string, mixed> $oldDef
     * @param array<string, mixed> $newDef
     */
    public static function isDatatypeModified(array $oldDef, array $newDef): bool
    {
        return self::hasChangedKeys($oldDef, $newDef, self::DATATYPE_KEYS);
    }

    /**
     * Return true when any foreign key attribute differs between old and new definitions.
     *
     * @param array<string, mixed> $oldDef
     * @param array<string, mixed> $newDef
     */
    public static function isForeignKeyModified(array $oldDef, array $newDef): bool
    {
        return self::hasChangedKeys($oldDef, $newDef, self::FK_KEYS);
    }

    /**
     * @param array<string, mixed> $oldDef
     * @param array<string, mixed> $newDef
     * @param list<string> $keys
     */
    private static function hasChangedKeys(array $oldDef, array $newDef, array $keys): bool
    {
        foreach ($keys as $name) {
            $oldHas = array_key_exists($name, $oldDef) && $oldDef[$name] !== null;
            $newHas = array_key_exists($name, $newDef) && $newDef[$name] !== null;
            if ($oldHas && $newHas && $oldDef[$name] != $newDef[$name]) {
                return true;
            }
            if (!$newHas && !empty($oldDef[$name])) {
                return true;
            }
            if (!$oldHas && !empty($newDef[$name])) {
                return true;
            }
        }

        return false;
    }
}
