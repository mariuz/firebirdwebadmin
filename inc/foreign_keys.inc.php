<?php
// File           foreign_keys.inc.php / FirebirdWebAdmin
// Purpose        functions regarding foreign keys
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// find the foreign keys defined for $table,
// only foreign keys over single columns are taken into consideration
//
function get_foreignkeys($tablename, $privilege = null)
{
    $sql = 'SELECT I2.RDB$RELATION_NAME FKTABLE,'
                .' IS1.RDB$FIELD_NAME FKFIELD,'
                .' IS2.RDB$FIELD_NAME TFIELD'
           .' FROM RDB$RELATION_CONSTRAINTS RC'
     .' INNER JOIN RDB$INDICES I1 ON RC.RDB$INDEX_NAME=I1.RDB$INDEX_NAME'
     .' INNER JOIN RDB$INDICES I2 ON I1.RDB$FOREIGN_KEY=I2.RDB$INDEX_NAME'
     .' INNER JOIN RDB$INDEX_SEGMENTS IS1 ON I2.RDB$INDEX_NAME=IS1.RDB$INDEX_NAME'
     .' INNER JOIN RDB$INDEX_SEGMENTS IS2 ON I1.RDB$INDEX_NAME=IS2.RDB$INDEX_NAME'
          .' WHERE RC.RDB$RELATION_NAME=?'
            ." AND RC.RDB\$CONSTRAINT_TYPE='FOREIGN KEY'"
            .' AND I1.RDB$SEGMENT_COUNT=1';

    $query = @fbird_prepare($GLOBALS['dbhandle'], $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = @fbird_execute($query, (string) $tablename) or fb_error(__FILE__, __LINE__, $sql);

    $fk = array();
    while ($row = fbird_fetch_object($res)) {
        $fktable = trim($row->FKTABLE);
        if (empty($privilege)  ||  in_array($privilege, $GLOBALS['s_tables'][$fktable]['privileges'])) {
            $fk[trim($row->TFIELD)] = array('table' => $fktable,
                                            'column' => trim($row->FKFIELD),
                                            );
        }
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return $fk;
}

//
// return TRUE if the table $tablename contains a column with a foreign key definition
//
function have_fk($tablename)
{
    if (!isset($GLOBALS['s_fields'][$tablename]) || !is_array($GLOBALS['s_fields'][$tablename])) {
        return false;
    }

    return count(array_filter($GLOBALS['s_fields'][$tablename], static function ($a) {
        return isset($a['foreign']);
    })) > 0;
}

//
// return infos about a tables foreign keys in an array
//
function get_fk_lookups_data($tablename, $fk_lookups)
{
    $lookups_data = array();
    $fk_defs = get_foreignkeys($tablename, 'S');
    foreach ($fk_defs as $colname => $defs) {

        // skip foreign keys with more than FKLOOKUP_ENTRIES values
        if (!isset($GLOBALS['s_tables'][$defs['table']]['count'])) {
            $GLOBALS['s_tables'][$defs['table']]['count'] = get_table_count($defs['table']);
        }
        if ($GLOBALS['s_tables'][$defs['table']]['count'] > FKLOOKUP_ENTRIES) {
            continue;
        }

        $fk_table_cols = isset($GLOBALS['s_fields'][$defs['table']]) ? table_columns($defs['table']) : array();
        $requested_field = ifsetor($fk_lookups[$colname], $defs['column']);
        if (!in_array($requested_field, $fk_table_cols, true)) {
            $requested_field = $defs['column'];
        }

        $quoted_fk_table = fb_quote_identifier($defs['table']);
        $quoted_fk_col = fb_quote_identifier($defs['column']);
        $quoted_val_col = fb_quote_identifier($requested_field);
        if ($quoted_fk_table === false || $quoted_fk_col === false || $quoted_val_col === false) {
            continue;
        }

        $value_expr = ($requested_field != $defs['column'])
            ? 'COALESCE('.$quoted_val_col.", '')"." || ' - '".' || '.$quoted_fk_col
            : $quoted_fk_col;

        $sql = 'SELECT '.$quoted_fk_col.', '.$value_expr.' FROM '.$quoted_fk_table.' ORDER BY '.$value_expr.' ASC';
        $res = fbird_query($GLOBALS['dbhandle'], $sql) or fb_error(__FILE__, __LINE__, $sql);

        $data = array();
        while ($row = fbird_fetch_row($res)) {
            $data[trim((string) ($row[0] ?? ''))] = trim((string) ($row[1] ?? ''));
        }
        fbird_free_result($res);

        $lookups_data[$colname] = array('table' => $defs['table'],
                                        'column' => $defs['column'],
                                        'data' => $data, );
    }

    return $lookups_data;
}
