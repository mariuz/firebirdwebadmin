<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

final class DdlBuilder
{
    public const ALLOWED_DATATYPES = [
        'SMALLINT', 'INTEGER', 'BIGINT', 'INT64', 'INT128', 'FLOAT', 'DOUBLE',
        'DOUBLE PRECISION', 'BOOLEAN', 'DECFLOAT(16)', 'DECFLOAT(34)', 'DECIMAL',
        'NUMERIC', 'CHAR', 'CHARACTER', 'VARCHAR', 'DATE', 'TIME',
        'TIME WITH TIME ZONE', 'TIMESTAMP', 'TIMESTAMP WITH TIME ZONE',
        'BLOB', 'CSTRING',
    ];

    public const VALID_FK_ACTIONS = ['NO ACTION', 'CASCADE', 'SET DEFAULT', 'SET NULL'];

    /**
     * @param array<string, mixed> $defs
     */
    public static function buildDatatype(array $defs): string
    {
        $datatype = strtoupper(trim((string) ($defs['type'] ?? '')));
        if (!in_array($datatype, self::ALLOWED_DATATYPES, true)) {
            return '';
        }

        $sql = '';
        switch ($datatype) {
            case 'CHAR':
            case 'CHARACTER':
            case 'VARCHAR':
                $sql .= $datatype;
                if (isset($defs['size']) && (int) $defs['size'] > 0) {
                    $sql .= ' (' . (int) $defs['size'] . ')';
                }
                if (!empty($defs['charset']) && $defs['charset'] != 'NONE' && Identifiers::isValid($defs['charset'])) {
                    $sql .= ' CHARACTER SET ' . $defs['charset'];
                }
                break;

            case 'DECIMAL':
            case 'NUMERIC':
                $sql .= $datatype;
                if (isset($defs['prec']) && (int) $defs['prec'] > 0) {
                    $sql .= ' (' . (int) $defs['prec'];
                    if (isset($defs['scale']) && (int) $defs['scale'] > 0) {
                        $sql .= ',' . (int) $defs['scale'];
                    }
                    $sql .= ')';
                }
                break;

            case 'BLOB':
                $sql .= $datatype;
                if (isset($defs['stype']) && $defs['stype'] !== '') {
                    $stype = trim((string) $defs['stype']);
                    if (preg_match('/^-?[0-9]+$/', $stype) === 1 || in_array(strtoupper($stype), ['TEXT', 'BINARY'], true)) {
                        $sql .= ' SUB_TYPE ' . $stype;
                    }
                }
                if (isset($defs['segsize']) && $defs['segsize'] !== '' && (int) $defs['segsize'] > 0) {
                    $sql .= ' SEGMENT SIZE ' . (int) $defs['segsize'];
                }
                if (!empty($defs['charset']) && $defs['charset'] != 'NONE' && Identifiers::isValid($defs['charset'])) {
                    $sql .= ' CHARACTER SET ' . $defs['charset'];
                }
                break;

            case 'DOUBLE':
                $sql .= 'DOUBLE PRECISION';
                break;

            default:
                $sql .= $datatype;
        }

        return $sql;
    }

    /**
     * @param array<string, mixed> $coldef
     */
    public static function buildColumnDef(array $coldef, string $mode = 'create', int $dialect = 3): string
    {
        if (!isset($coldef['name'])) {
            return '';
        }

        $qName = Identifiers::quote($coldef['name'], $dialect);
        if ($qName === false) {
            return '';
        }
        $sql = "\t" . $qName . "\t";

        if (isset($coldef['domain']) && $coldef['domain'] != '') {
            $qDomain = Identifiers::quote($coldef['domain'], $dialect);
            if ($qDomain === false) {
                return '';
            }
            $sql .= $qDomain;
        } elseif (isset($coldef['comp']) && $coldef['comp'] != '') {
            $sql .= 'COMPUTED BY (' . $coldef['comp'] . ')';
        } elseif (isset($coldef['type'])) {
            $dtype = self::buildDatatype($coldef);
            if ($dtype === '') {
                return '';
            }
            $sql .= $dtype;
        } else {
            return '';
        }

        if (isset($coldef['default']) && $coldef['default'] != '') {
            $sql .= ' DEFAULT ' . $coldef['default'];
        }
        if (isset($coldef['notnull']) && $coldef['notnull'] != '') {
            $sql .= ' NOT null';
        }
        if (isset($coldef['unique']) && $coldef['unique'] != '') {
            $sql .= ' UNIQUE';
        }
        if (isset($coldef['check']) && $coldef['check'] != '') {
            $sql .= ' CHECK (' . $coldef['check'] . ')';
        }
        if ($mode === 'alter' && isset($coldef['primary'])) {
            $sql .= ' PRIMARY KEY';
        }

        if (isset($coldef['fk_table']) && $coldef['fk_table'] != '') {
            $qFkTable = Identifiers::quote($coldef['fk_table'], $dialect);
            if ($qFkTable === false) {
                return '';
            }

            if (isset($coldef['fk_name']) && $coldef['fk_name'] != '') {
                $qFkName = Identifiers::quote($coldef['fk_name'], $dialect);
                if ($qFkName === false) {
                    return '';
                }
                $sql .= ' CONSTRAINT ' . $qFkName;
            }

            $sql .= ' REFERENCES ' . $qFkTable;

            if (isset($coldef['fk_column']) && $coldef['fk_column'] != '') {
                $qFkCol = Identifiers::quote($coldef['fk_column'], $dialect);
                if ($qFkCol === false) {
                    return '';
                }
                $sql .= ' (' . $qFkCol . ')';
            }

            if (isset($coldef['on_update']) && $coldef['on_update'] != '') {
                $action = strtoupper(trim((string) $coldef['on_update']));
                if (in_array($action, self::VALID_FK_ACTIONS, true)) {
                    $sql .= ' ON UPDATE ' . $action;
                }
            }

            if (isset($coldef['on_delete']) && $coldef['on_delete'] != '') {
                $action = strtoupper(trim((string) $coldef['on_delete']));
                if (in_array($action, self::VALID_FK_ACTIONS, true)) {
                    $sql .= ' ON DELETE ' . $action;
                }
            }
        }

        if (isset($coldef['collate']) && $coldef['collate'] != '' && Identifiers::isValid($coldef['collate'])) {
            $sql .= ' COLLATE ' . $coldef['collate'];
        }

        return $sql;
    }
}
