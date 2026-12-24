<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure Firebird table DDL builders for CREATE TABLE, ALTER TABLE ADD/DROP/MODIFY COLUMN.
 */
final class TableAlterDdl
{
    /**
     * Find any column names that collide with Firebird reserved keywords.
     *
     * @param list<array<string, mixed>> $colDefs
     * @param list<string>               $reservedWords
     * @return list<string>
     */
    public static function findReservedColumnNames(array $colDefs, array $reservedWords): array
    {
        $hits = [];
        foreach ($colDefs as $colDef) {
            $name = is_string($colDef['name'] ?? null) ? strtoupper($colDef['name']) : '';
            if ($name !== '' && in_array($name, $reservedWords, true)) {
                $hits[] = $name;
            }
        }

        return $hits;
    }

    /**
     * Build a CREATE TABLE statement from column definition arrays.
     *
     * @param list<array<string, mixed>> $colDefs
     * @return array{sql: string, error: ?string}
     */
    public static function buildCreateTable(string $tableName, array $colDefs, int $dialect = 3): array
    {
        $qTable = Identifiers::quote($tableName, $dialect);
        if ($qTable === false) {
            return ['sql' => '', 'error' => 'Invalid table name'];
        }
        if ($colDefs === []) {
            return ['sql' => '', 'error' => 'Invalid column definition'];
        }

        $lines = [];
        $pkeys = [];
        foreach ($colDefs as $colDef) {
            $colSql = DdlBuilder::buildColumnDef($colDef, 'create', $dialect);
            if ($colSql === '') {
                return ['sql' => '', 'error' => 'Invalid column definition'];
            }
            $lines[] = $colSql;

            if (!empty($colDef['primary'])) {
                $qPk = Identifiers::quote($colDef['name'] ?? '', $dialect);
                if ($qPk !== false) {
                    $pkeys[] = $qPk;
                }
            }
        }

        if ($pkeys !== []) {
            $lines[] = "\tPRIMARY KEY\t(" . implode(', ', $pkeys) . ')';
        }

        return [
            'sql' => 'CREATE TABLE ' . $qTable . " (\n" . implode(",\n", $lines) . "\n);",
            'error' => null,
        ];
    }

    /**
     * Build an ALTER TABLE ADD <coldef>; statement.
     *
     * @param array<string, mixed> $colDef
     */
    public static function buildAddColumn(string $tableName, array $colDef, int $dialect = 3): ?string
    {
        $qTable = Identifiers::quote($tableName, $dialect);
        $colSql = DdlBuilder::buildColumnDef($colDef, 'alter', $dialect);
        if ($qTable === false || $colSql === '') {
            return null;
        }

        return 'ALTER TABLE ' . $qTable . " ADD \n" . $colSql . ';';
    }

    /**
     * Build ALTER TABLE DROP <col> (or DROP TABLE when dropping the final column).
     */
    public static function buildDropColumnOrTable(string $tableName, string $colName, int $totalColumns, int $dialect = 3): ?string
    {
        $qTable = Identifiers::quote($tableName, $dialect);
        $qCol = Identifiers::quote($colName, $dialect);
        if ($qTable === false || $qCol === false) {
            return null;
        }

        return $totalColumns > 1
            ? 'ALTER TABLE ' . $qTable . ' DROP ' . $qCol
            : 'DROP TABLE ' . $qTable;
    }

    /**
     * Build a compound ALTER TABLE statement for modifying a column's type, constraints,
     * domain, position, or name.
     *
     * @param array<string, mixed> $oldDef
     * @param array<string, mixed> $newDef
     * @param array<string, mixed> $post
     * @param list<string>         $reservedWords
     * @return array{sql: string, reservedRename: ?string, newDomainType: ?string}
     */
    public static function buildModifyColumn(
        string $tableName,
        string $colName,
        array $oldDef,
        array $newDef,
        array $post,
        array $reservedWords,
        int $dialect = 3
    ): array {
        $qTable = Identifiers::quote($tableName, $dialect);
        $qCol = Identifiers::quote($colName, $dialect);
        if ($qTable === false || $qCol === false) {
            return ['sql' => '', 'reservedRename' => null, 'newDomainType' => null];
        }

        $clauses = [];
        $reservedRename = null;
        $newDomainType = null;
        $isDomain = ($newDef['domain'] ?? '') === 'Yes';

        if (!$isDomain) {
            if (ColumnDiff::isDatatypeModified($oldDef, $newDef)) {
                $dtype = DdlBuilder::buildDatatype($newDef);
                if ($dtype !== '') {
                    $clauses[] = 'ALTER ' . $qCol . ' TYPE ' . $dtype;
                }
            }

            if (!empty($newDef['pk_del'])) {
                $qC = Identifiers::quote($oldDef['primary'] ?? '', $dialect);
                if ($qC !== false) {
                    $clauses[] = 'DROP CONSTRAINT ' . $qC;
                }
            }

            if (!empty($newDef['fk_del'])) {
                $qC = Identifiers::quote($oldDef['fk_name'] ?? '', $dialect);
                if ($qC !== false) {
                    $clauses[] = 'DROP CONSTRAINT ' . $qC;
                }
            }

            if (!empty($newDef['uq_del'])) {
                $qC = Identifiers::quote($oldDef['unique'] ?? '', $dialect);
                if ($qC !== false) {
                    $clauses[] = 'DROP CONSTRAINT ' . $qC;
                }
            }

            if (empty($newDef['fk_del']) && ColumnDiff::isForeignKeyModified($oldDef, $newDef)) {
                $qFkColLocal = Identifiers::quote($newDef['name'] ?? '', $dialect);
                $qFkTable = Identifiers::quote($newDef['fk_table'] ?? '', $dialect);
                if ($qFkColLocal !== false && $qFkTable !== false) {
                    if (!empty($oldDef['fk_name'])) {
                        $qOldFk = Identifiers::quote($oldDef['fk_name'], $dialect);
                        if ($qOldFk !== false) {
                            $clauses[] = 'DROP CONSTRAINT ' . $qOldFk;
                        }
                    }

                    $fkClause = 'ADD';
                    if (!empty($newDef['fk_name'])) {
                        $qNewFk = Identifiers::quote($newDef['fk_name'], $dialect);
                        if ($qNewFk !== false) {
                            $fkClause .= ' CONSTRAINT ' . $qNewFk;
                        }
                    }
                    $fkClause .= ' FOREIGN KEY (' . $qFkColLocal . ') REFERENCES ' . $qFkTable . ' ';
                    if (is_string($newDef['fk_column'] ?? null) && $newDef['fk_column'] !== '') {
                        $qFkColRef = Identifiers::quote($newDef['fk_column'], $dialect);
                        if ($qFkColRef !== false) {
                            $fkClause .= '(' . $qFkColRef . ') ';
                        }
                    }
                    if (is_string($newDef['on_update'] ?? null) && $newDef['on_update'] !== '') {
                        $act = strtoupper(trim($newDef['on_update']));
                        if (in_array($act, DdlBuilder::VALID_FK_ACTIONS, true)) {
                            $fkClause .= ' ON UPDATE ' . $act;
                        }
                    }
                    if (is_string($newDef['on_delete'] ?? null) && $newDef['on_delete'] !== '') {
                        $act = strtoupper(trim($newDef['on_delete']));
                        if (in_array($act, DdlBuilder::VALID_FK_ACTIONS, true)) {
                            $fkClause .= ' ON DELETE ' . $act;
                        }
                    }
                    $clauses[] = $fkClause;
                }
            }
        }

        if ($isDomain && isset($post['cd_def_domainmod']) && is_string($post['cd_def_domainmod']) && $post['cd_def_domainmod'] !== ($newDef['type'] ?? '')) {
            $qDom = Identifiers::quote($post['cd_def_domainmod'], $dialect);
            if ($qDom !== false) {
                $newDomainType = $post['cd_def_domainmod'];
                $clauses[] = 'ALTER ' . $qCol . ' ' . $qDom;
            }
        }

        if (isset($post['tb_modcol_pos']) && is_numeric($post['tb_modcol_pos']) && (int) $post['tb_modcol_pos'] > 0) {
            $clauses[] = 'ALTER ' . $qCol . ' POSITION ' . (int) $post['tb_modcol_pos'];
        }

        if (isset($post['cd_def_namemod']) && is_string($post['cd_def_namemod']) && $post['cd_def_namemod'] !== $colName) {
            $upperNew = strtoupper(is_string($newDef['name'] ?? null) ? $newDef['name'] : $post['cd_def_namemod']);
            if (in_array($upperNew, $reservedWords, true)) {
                $reservedRename = $upperNew;
            } else {
                $qNewName = Identifiers::quote($post['cd_def_namemod'], $dialect);
                if ($qNewName !== false) {
                    $clauses[] = 'ALTER ' . $qCol . ' TO ' . $qNewName;
                }
            }
        }

        if ($clauses === []) {
            return ['sql' => '', 'reservedRename' => $reservedRename, 'newDomainType' => $newDomainType];
        }

        return [
            'sql' => 'ALTER TABLE ' . $qTable . ' ' . implode(', ', $clauses) . ';',
            'reservedRename' => $reservedRename,
            'newDomainType' => $newDomainType,
        ];
    }
}
