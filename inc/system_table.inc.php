<?php
// File           system_table.inc.php / FirebirdWebAdmin
// Purpose        functions concerning $s_system_table, the table to display
//                on the System Table panel
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2001-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// return an array to display an the System Table panel
//
function get_systable($s_systable)
{
    global $dbhandle;

    $allowed_systables = get_system_tables(SERVER_FAMILY, SERVER_VERSION);
    if (empty($s_systable['table']) || !in_array($s_systable['table'], $allowed_systables, true)) {
        return array();
    }

    // get the field names and types
    $sql = 'SELECT RDB$RELATION_FIELDS.RDB$FIELD_NAME AS FNAME,'
                 .' RDB$RELATION_FIELDS.RDB$FIELD_POSITION,'
                 .' RDB$FIELD_TYPE AS FTYPE,'
                 .' RDB$FIELD_SUB_TYPE AS STYPE'
            .' FROM RDB$RELATION_FIELDS, RDB$FIELDS'
           .' WHERE RDB$RELATION_NAME=?'
             .' AND RDB$FIELD_SOURCE=RDB$FIELDS.RDB$FIELD_NAME'
       .' ORDER BY RDB$FIELD_POSITION';

    $meta_query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($meta_query, $s_systable['table']) or fb_error(__FILE__, __LINE__, $sql);

    $table = array();
    while ($row = fbird_fetch_object($res)) {
        $type = (isset($row->FTYPE)) ? $row->FTYPE : null;
        $stype = (isset($row->STYPE)) ? $row->STYPE : null;
        $table[trim($row->FNAME)]['type'] = get_datatype($type, $stype);
    }
    fbird_free_result($res);
    fbird_free_query($meta_query);

    if (empty($table)) {
        return array();
    }

    $valid_fields = array_keys($table);
    $col_types = array();
    foreach ($table as $fname => $meta) {
        $col_types[$fname] = (string) ($meta['type'] ?? '');
    }

    $built = \FirebirdWebAdmin\Database\SystemTableHelper::buildSelectQuery(
        (string) $s_systable['table'],
        $valid_fields,
        !empty($s_systable['sysdata']),
        (string) ($s_systable['ffield'] ?? ''),
        (string) ($s_systable['fvalue'] ?? ''),
        $col_types,
        (string) ($s_systable['order'] ?? ''),
        (string) ($s_systable['dir'] ?? 'ASC')
    );
    $sql = $built['sql'];
    $params = $built['params'];

    if (!empty($params)) {
        $data_query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
        $res = fbird_execute($data_query, ...$params) or fb_error(__FILE__, __LINE__, $sql);
    } else {
        $data_query = null;
        $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    }

    while ($row = fbird_fetch_object($res)) {
        foreach (array_keys($table) as $fname) {
            if ($row->$fname === 0) {
                $table[$fname]['col'][] = '0';
            } elseif (!isset($row->$fname)  || empty($row->$fname)) {
                $table[$fname]['col'][] = '&nbsp;';
            } elseif ($table[$fname]['type'] == 'BLOB') {
                $table[$fname]['col'][] = '<i>BLOB</i>';
            } else {
                $table[$fname]['col'][] = fb_escape_html(trim((string) $row->$fname));
            }
        }
    }
    fbird_free_result($res);
    if ($data_query !== null) {
        fbird_free_query($data_query);
    }

    return $table;
}

//
// display the system table onto the System Table panel
//
function get_systable_html($table, $s_systable)
{
    $html = "<table id=\"systable\" class=\"table table-bordered table-hover tsep\" cellpadding=\"2\">\n<thead><tr>\n";
    foreach (array_keys($table) as $colname) {
        if ($s_systable['order'] == $colname) {
            $headstr = ($s_systable['dir'] == 'ASC') ? '*&nbsp;'.$colname : $colname.'&nbsp;*';
        } else {
            $headstr = $colname;
        }
        $url = url_session('database.php?order='.$colname);
        $html .= '<th><a href="'.$url.'">'.$headstr."</a></th>\n";
    }
    $html .= "</tr></thead>\n";

    $systable_textblobs = systable_textblobs();
    $blob_def = $systable_textblobs[$s_systable['table']] ?? null;
    if (is_array($blob_def)) {
        foreach ($blob_def['columns'] as $col) {
            $GLOBALS['s_wt']['blob_as'][$col] = 'text';
        }
    }

    $first_col = array_key_first($table);
    if ($first_col !== null && isset($table[$first_col]['col'])) {
        $rows = count($table[$first_col]['col']);
        $class = 'wttr2';

        // loop the rows
        for ($i = 0; $i < $rows; ++$i) {
            $class = ($class == 'wttr1') ? 'wttr2' : 'wttr1';
            $html .= '<tr class="'.$class."\">\n";

            // loop the columns
            foreach ($table as $colname => $colarr) {
                $align = ($colarr['type'] == 'BLOB') ? 'center' : 'right';
                $val = $colarr['col'][$i];

                if (is_array($blob_def)
                &&  $val != '&nbsp;'
                &&  in_array($colname, $blob_def['columns'], true)) {
                    $row_idx_values = array();
                    foreach ($blob_def['indices'] as $idx_col) {
                        $row_idx_values[$idx_col] = $table[$idx_col]['col'][$i] ?? '';
                    }
                    $where = urlencode(\FirebirdWebAdmin\Database\SystemTableHelper::buildBlobWhereClause($blob_def['indices'], $row_idx_values));
                    $blob_url = 'showblob.php?where='.$where.'&amp;table='.urlencode((string) $s_systable['table']).'&amp;col='.urlencode((string) $colname);
                    $val = '<a href="'.$blob_url.'" target="_blank">'.$val.'</a>';
                }

                $html .= '<td align="'.$align.'">'.$val."</td>\n";
            }
            $html .= "</tr>\n";
        }
    }
    $html .= "</table>\n";

    return $html;
}

//
// delivers the definitions for the blob links on the systemtables panel
//
function systable_textblobs()
{
    return \FirebirdWebAdmin\Database\SystemTableHelper::textBlobDefinitions();
}

function systable_field_select($table, $field = null)
{
    global $db_strings;

    $cols = get_table_fields($table);

    return '<label for="db_sysfield">'.$db_strings['FField']."</label><br>\n"
         .get_selectlist('db_sysfield', $cols, $field, true,
                           array('data-action' => 'systable-filter-values',
                                 'data-table' => (string) $table,
                                 'id' => 'db_sysvalues_list', )
                           );
}

function systable_value_select($table, $field, $value = null)
{
    global $dbhandle, $db_strings;

    $allowed_systables = get_system_tables(SERVER_FAMILY, SERVER_VERSION);
    if (!in_array($table, $allowed_systables, true) || !in_array($field, get_table_fields($table), true)) {
        return '';
    }

    $sql = 'SELECT DISTINCT '.$field.' AS FNAME FROM '.$table;
    $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $values = array();
    while ($row = fbird_fetch_object($res)) {
        $values[] = trim((string) ($row->FNAME ?? ''));
    }
    fbird_free_result($res);

    return '<label for="db_sysvalue">'.$db_strings['FValue']."</label><br>\n"
         .get_selectlist('db_sysvalue', $values, $value, true);
}
