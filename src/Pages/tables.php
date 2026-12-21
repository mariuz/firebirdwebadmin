<?php
if (!function_exists('toggle_all_tables')) {
function toggle_all_tables($tables, $status)
{
    foreach (array_keys($tables) as $name) {
        if (!$tables[$name]['is_view']) {
            $tables[$name]['status'] = $status;
        }
    }

    return $tables;
}

function get_column_fk_defs($cname, $iname)
{
    global $dbhandle;

    $defs = array('fk_name' => $cname);

    $trans = fbird_trans(TRANS_READ, $dbhandle);
    $sql = 'SELECT RDB$UPDATE_RULE,'
                .' RDB$DELETE_RULE'
           .' FROM RDB$REF_CONSTRAINTS'
          .' WHERE RDB$CONSTRAINT_NAME=?';
    $q1 = @fbird_prepare($trans, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = @fbird_execute($q1, (string) $cname) or fb_error(__FILE__, __LINE__, $sql);
    $row = ($res) ? fbird_fetch_row($res) : false;
    if ($res) {
        fbird_free_result($res);
    }
    fbird_free_query($q1);
    $defs['on_update'] = $row ? trim($row[0]) : '';
    $defs['on_delete'] = $row ? trim($row[1]) : '';

    $sql = 'SELECT I2.RDB$RELATION_NAME,'
                .' SE.RDB$FIELD_NAME'
           .' FROM RDB$INDICES I1'
     .' INNER JOIN RDB$INDICES I2 ON I1.RDB$FOREIGN_KEY=I2.RDB$INDEX_NAME'
     .' INNER JOIN RDB$INDEX_SEGMENTS SE ON I2.RDB$INDEX_NAME=SE.RDB$INDEX_NAME'
          .' WHERE I1.RDB$INDEX_NAME=?';
    $q2 = @fbird_prepare($trans, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = @fbird_execute($q2, (string) $iname) or fb_error(__FILE__, __LINE__, $sql);
    $row = ($res) ? fbird_fetch_row($res) : false;
    if ($res) {
        fbird_free_result($res);
    }
    fbird_free_query($q2);
    $defs['fk_table'] = $row ? trim($row[0]) : '';
    $defs['fk_column'] = $row ? trim($row[1]) : '';

    fbird_commit($trans);

    return $defs;
}
}

// File           tables.php / FirebirdWebAdmin
// Purpose        acting with the tables of the selected database
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


require './inc/script_start.inc.php';

//
// script is called from the create table form
//
if (have_panel_permissions($s_login['user'], 'tb_create', true)) {
    if (isset($_POST['tb_create_doit'])) {
        $s_create_table = $_POST['tb_create_table'];

        // this is the first step, $s_create_num is still unset
        if (!isset($s_create_num) || empty($s_create_num)) {
            if (isset($_POST['tb_create_num'])  &&  (int) $_POST['tb_create_num'] > 0) {
                $s_create_num = $_POST['tb_create_num'];
                $s_coldefs = array();
            }
        }

        // second step, get the column definitions,
        //              build the sql-statement and
        //              create the table 
        else {
            $rwords = array();
            for ($idx = 0; $idx < $s_create_num; ++$idx) {
                // save the form values into $s_coldefs
                save_coldef($idx);

                // interbase keywords are not allowed as column names 
                if (in_array(strtoupper($s_coldefs[$idx]['name']), get_reserved_words(SERVER_FAMILY, SERVER_VERSION))) {
                    $rwords[] = strtoupper($s_coldefs[$idx]['name']);
                }
            }

            if (count($rwords) > 0) {
                $cnt = count($rwords);
                $warning = ($cnt == 1) ? sprintf($WARNINGS['NAME_IS_KEYWORD'], $rwords[0])
                                       : sprintf($WARNINGS['NAMES_ARE_KEYWORDS'], implode(', ', $rwords));
            } else {
                // build the CREATE TABLE sql-statement
                $q_table = fb_quote_identifier($s_create_table);
                if ($q_table === false) {
                    $error = 'Invalid table name';
                } else {
                    $sql = "CREATE TABLE $q_table (\n";
                    $col_error = false;

                    // loop over the number of columns 
                    // and build the <col_def> parts of the query
                    for ($idx = 0; $idx < $s_create_num; ++$idx) {
                        $coldef = build_coldef($idx);
                        if ($coldef === '') {
                            $col_error = true;
                            break;
                        }
                        $sql .= $coldef;

                        if (isset($s_coldefs[$idx]['primary'])) {   // collect fieldnames for the PRIMARY KEY
                            $q_pk = fb_quote_identifier($s_coldefs[$idx]['name']);
                            if ($q_pk !== false) {
                                $pkeys[] = $q_pk;
                            }
                        }
                        $sql .= ",\n";
                    }
                    if ($col_error) {
                        $sql = '';
                        $error = 'Invalid column definition';
                    } else {
                        if (isset($pkeys)) {
                            $sql .= "\tPRIMARY KEY\t(".implode(', ', $pkeys)."),\n";
                        }
                        $sql = substr($sql, 0, -2);      // remove the last ',\n'
                        $sql .= "\n);";
                    }
                }
            }
        }
    }
}

//
// cancel button on the create table panel was pressed
//
if (isset($_POST['tb_create_cancel'])) {
    $s_create_num = '';
    $s_coldefs = array();
}

//
// script is called from the modify table form
//
if (isset($_POST['tb_modify_doit'])) {
    if (!empty($_POST['tb_modify_name']) && fb_validate_table_name($_POST['tb_modify_name'])) {
        $s_modify_name = $_POST['tb_modify_name'];

        set_panel_title('tb_modify', $ptitle_strings['tb_modify'].': '.$s_modify_name);
    }
}

//
// prevent bypassing of the $HIDE_PANEL setting for the modify column actions
//
if ((!have_panel_permissions($s_login['user'], 'tb_modify', true))
&&  (isset($_POST['tb_modify_del'])  ||  isset($_POST['tb_modadd_doit'])  ||  isset($_POST['tb_modcol_doit']))) {
    http_response_code(403);
    die('Forbidden');
}

//
// script is called via the Ready button on the modify table form
//
if (isset($_POST['tb_modify_ready'])) {
    $s_modify_name = '';
    set_panel_title('tb_modify', $ptitle_strings['tb_modify']);
}

//
// script is called via the Add Column button on the modify table form
//
if (isset($_POST['tb_modify_add'])) {
    $s_coldefs['add'] = array();
    $col_add_flag = true;
}



//
// add the new column to the table
//
if (isset($_POST['tb_modadd_doit'])) {
    save_coldef('add');

    // interbase keywords are not allowed as column names     
    if (in_array(strtoupper($s_coldefs['add']['name']), get_reserved_words(SERVER_FAMILY, SERVER_VERSION))) {
        $warning = sprintf($WARNINGS['NAME_IS_KEYWORD'], strtoupper($s_coldefs['add']['name']));

        // show the add-column form again
        $col_add_flag = true;
    } else {
        $q_table = fb_validate_table_name($s_modify_name) ? fb_quote_identifier($s_modify_name) : false;
        $coldef = build_coldef('add', 'alter');
        if ($q_table !== false && $coldef !== '') {
            $sql = "ALTER TABLE $q_table ADD \n";
            $sql .= $coldef;
            $sql .= ';';

            $add_flag = true;
        } else {
            $error = 'Invalid table or column definition';
        }
    }
}

//
// script is called via the Delete Column button from the modify table form
//
if (isset($_POST['tb_modify_del'])
&&  isset($_POST['tb_modify_dname'])  &&  !empty($_POST['tb_modify_dname'])
&&  fb_validate_table_name($s_modify_name)
&&  fb_validate_column_name($s_modify_name, $_POST['tb_modify_dname'])) {
    $cname = $_POST['tb_modify_dname'];

    $deps = get_dependencies(OT_RELATION, $s_modify_name, $cname);
    if (count($deps) > 0) {
        $message = sprintf($MESSAGES['HAVE_DEPENDENCIES'], $tb_strings['Column'], $cname, dependencies_string($deps));
    } else {
        $q_table = fb_quote_identifier($s_modify_name);
        $q_col = fb_quote_identifier($cname);
        $drop_statement = count(table_columns($s_modify_name)) > 1
                            ? 'ALTER TABLE '.$q_table.' DROP '.$q_col
                            : 'DROP TABLE '.$q_table;

        if ($s_cust['askdel'] == true) {
            $s_confirmations['column'] =
                array('msg' => sprintf($MESSAGES['CONFIRM_COLUMN_DELETE'], $cname, $s_modify_name),
                      'sql' => $drop_statement, );
        } else {
            $sql = $drop_statement;
        }
    }
}

//
// script is called via the Modify Column button from the modify table form
//
if (isset($_POST['tb_modify_col'])
&&  isset($_POST['tb_modify_mname'])  &&  !empty($_POST['tb_modify_mname'])) {
    $s_modify_col = $_POST['tb_modify_mname'];
    foreach ($s_fields[$s_modify_name] as $field) {
        if ($field['name'] == $s_modify_col) {
            $s_coldefs['mod'] = $field;

            $s_coldefs['mod']['foreign_cols'] = $s_coldefs['mod']['primary_cols'] = $s_coldefs['mod']['unique_cols'] = 0;
            if (isset($field['foreign'])) {
                $s_coldefs['mod']
                    = array_merge($s_coldefs['mod'],
                                  get_column_fk_defs($field['foreign'], $s_foreigns[$field['foreign']]['index']));
                $s_coldefs['mod']['foreign_cols'] = $s_foreigns[$field['foreign']]['cols'];
            }

            if (isset($field['primary'])) {
                $s_coldefs['mod']['primary_cols'] = $s_primaries[$field['primary']]['cols'];
            }

            if (isset($field['unique'])) {
                $s_coldefs['mod']['unique_cols'] = $s_uniques[$field['unique']]['cols'];
            }

            $s_coldefs['old'] = $s_coldefs['mod'];
            break;
        }
    }
    if (isset($s_coldefs['mod']['domain'])) {
        $warning = $WARNINGS['CAN_NOT_ALTER_DOMAINS'];
        $s_coldefs = array();
    } else {
        $s_coldefs['mod']['pk_del'] = $s_coldefs['mod']['fk_del'] = $s_coldefs['mod']['uq_del'] = false;
        $col_mod_flag = true;

        $js_stack .= js_request_table_columns();
    }
}

//
// altering the column definitions 
//
if (isset($_POST['tb_modcol_doit'])
&&  fb_validate_table_name($s_modify_name)
&&  fb_validate_column_name($s_modify_name, $s_modify_col)) {
    $mod_flag = false;
    $q_table = fb_quote_identifier($s_modify_name);
    $q_col = fb_quote_identifier($s_modify_col);
    $valid_fk_actions = array('NO ACTION', 'CASCADE', 'SET DEFAULT', 'SET NULL');
    $sql = 'ALTER TABLE '.$q_table.' ';

    save_coldef('mod');

    if (!isset($s_coldefs['mod']['domain'])  ||  $s_coldefs['mod']['domain'] != 'Yes') {
        if (datatype_is_modified($s_coldefs['old'], $s_coldefs['mod'])) {
            $dtype = build_datatype($s_coldefs['mod']);
            if ($dtype !== '') {
                // build sql for altering datatype definition
                $sql .= 'ALTER '.$q_col.' TYPE '.$dtype.', ';
                $mod_flag = true;
            }
        }

        // the delete primary key checkbox is checked
        if ($s_coldefs['mod']['pk_del'] == true) {
            $q_c = fb_quote_identifier($s_coldefs['old']['primary']);
            if ($q_c !== false) {
                $sql .= 'DROP CONSTRAINT '.$q_c.', ';
                $mod_flag = true;
            }
        }

        // the delete foreign key checkbox is checked
        if ($s_coldefs['mod']['fk_del'] == true) {
            $q_c = fb_quote_identifier($s_coldefs['old']['fk_name']);
            if ($q_c !== false) {
                $sql .= 'DROP CONSTRAINT '.$q_c.', ';
                $mod_flag = true;
            }
        }

        // the delete unique constraint checkbox is checked
        if ($s_coldefs['mod']['uq_del'] == true) {
            $q_c = fb_quote_identifier($s_coldefs['old']['unique']);
            if ($q_c !== false) {
                $sql .= 'DROP CONSTRAINT '.$q_c.', ';
                $mod_flag = true;
            }
        }

        // delete and recreate the foreign key constraint
        elseif (column_fk_is_modified($s_coldefs['old'], $s_coldefs['mod'])) {
            $q_fk_col_local = fb_quote_identifier($s_coldefs['mod']['name']);
            $q_fk_table = fb_quote_identifier($s_coldefs['mod']['fk_table']);
            if ($q_fk_col_local !== false && $q_fk_table !== false) {
                if (isset($s_coldefs['old']['fk_name'])  &&  !empty($s_coldefs['old']['fk_name'])) {
                    $q_old_fk = fb_quote_identifier($s_coldefs['old']['fk_name']);
                    if ($q_old_fk !== false) {
                        $sql .= 'DROP CONSTRAINT '.$q_old_fk.', ';
                    }
                }
                $sql .= 'ADD';
                if (!empty($s_coldefs['mod']['fk_name'])) {
                    $q_new_fk = fb_quote_identifier($s_coldefs['mod']['fk_name']);
                    if ($q_new_fk !== false) {
                        $sql .= ' CONSTRAINT '.$q_new_fk;
                    }
                }
                $sql .= ' FOREIGN KEY ('.$q_fk_col_local.')'
                       .' REFERENCES '.$q_fk_table.' ';
                if (isset($s_coldefs['mod']['fk_column'])  &&  $s_coldefs['mod']['fk_column'] != '') {
                    $q_fk_col_ref = fb_quote_identifier($s_coldefs['mod']['fk_column']);
                    if ($q_fk_col_ref !== false) {
                        $sql .= '('.$q_fk_col_ref.') ';
                    }
                }
                if (isset($s_coldefs['mod']['on_update'])  &&  $s_coldefs['mod']['on_update'] != '') {
                    $act = strtoupper(trim((string) $s_coldefs['mod']['on_update']));
                    if (in_array($act, $valid_fk_actions, true)) {
                        $sql .= ' ON UPDATE '.$act;
                    }
                }
                if (isset($s_coldefs['mod']['on_delete'])  &&  $s_coldefs['mod']['on_delete'] != '') {
                    $act = strtoupper(trim((string) $s_coldefs['mod']['on_delete']));
                    if (in_array($act, $valid_fk_actions, true)) {
                        $sql .= ' ON DELETE '.$act;
                    }
                }
                $sql .= ', ';
                $mod_flag = true;
            }
        }
    }

    // build sql for altering column domain
    if ((isset($s_coldefs['mod']['domain'])  &&  $s_coldefs['mod']['domain'] == 'Yes')
    && $_POST['cd_def_domainmod'] != $s_coldefs['mod']['type']) {
        $q_dom = fb_quote_identifier($_POST['cd_def_domainmod']);
        if ($q_dom !== false) {
            $s_coldefs['mod']['type'] = $_POST['cd_def_domainmod'];
            $sql .= 'ALTER '.$q_col.' '.$q_dom.', ';
            $mod_flag = true;
        }
    }

    // build sql for changing column position
    if (isset($_POST['tb_modcol_pos']) && $_POST['tb_modcol_pos'] !== '' && (int) $_POST['tb_modcol_pos'] > 0) {
        $sql .= 'ALTER '.$q_col.' POSITION '.(int) $_POST['tb_modcol_pos'].', ';
        $mod_flag = true;
    }

    // build sql for renaming of the column
    if (isset($_POST['cd_def_namemod']) && $_POST['cd_def_namemod'] != $s_modify_col) {
        // interbase keywords are not allowed as column names     
        if (in_array(strtoupper($s_coldefs['mod']['name']), get_reserved_words(SERVER_FAMILY, SERVER_VERSION))) {
            $warning = sprintf($WARNINGS['NAME_IS_KEYWORD'], strtoupper($s_coldefs['mod']['name']));
        } else {
            $q_new_name = fb_quote_identifier($_POST['cd_def_namemod']);
            if ($q_new_name !== false) {
                $sql .= 'ALTER '.$q_col.' TO '.$q_new_name.', ';
                $mod_flag = true;
            }
        }
    }

    if ($mod_flag) {
        $sql = substr($sql, 0, -2);      // remove the trailing ', '
        $sql .= ';';
    } else {
        $sql = '';
    }

    if ($s_wt['table'] == $s_modify_name) {
        $s_watch_buffer = '';
    }
}

//
// script is called from the delete table form
//
if (have_panel_permissions($s_login['user'], 'tb_delete', true)) {
    if (isset($_POST['tb_delete_doit'])
    &&  isset($_POST['tb_delete_name'])  &&  !empty($_POST['tb_delete_name'])
    &&  fb_validate_table_name($_POST['tb_delete_name'])) {
        $tname = $_POST['tb_delete_name'];

        $deps = get_dependencies(OT_RELATION, $tname);
        if (count($deps) > 0) {
            $message = sprintf($MESSAGES['HAVE_DEPENDENCIES'], $tb_strings['Table'], $tname, dependencies_string($deps));
        } else {
            $tstr = fb_quote_identifier($tname);
            $drop_statement = ($s_tables[$tname]['is_view'] == true) ? 'DROP VIEW '.$tstr : 'DROP TABLE '.$tstr;

            if ($s_cust['askdel'] == true) {
                $s_confirmations['table'] =
                    array('msg' => sprintf($MESSAGES['CONFIRM_TABLE_DELETE'], $tname),
                          'sql' => $drop_statement, );
            } else {
                $sql = $drop_statement;
            }

            if ($s_modify_name == $_POST['tb_delete_name']) {
                $s_modify_name = '';
            }
            if ($s_wt['table'] == $_POST['tb_delete_name']) {
                $s_wt['table'] = '';
                $s_watch_buffer = '';
            }
            if ($s_enter_name == $_POST['tb_delete_name']) {
                $s_enter_name = '';
                $s_enter_values = array();
            }
        }
    }
}

//
// drop multi-fields from table (tb_dropfields)
// author: valmor flores (https://github.com/valmorflores/)
//
if (isset($_POST['tb_dropfields_doit']) && have_panel_permissions($s_login['user'], 'tb_show', true)) {
    save_coldef('dropfields');    
    
    // Data from confirmation form
    $fields = isset($_POST['tb_checked_fields']) && is_array($_POST['tb_checked_fields']) ? $_POST['tb_checked_fields'] : array();
    $tablename = isset($_POST['tb_table_name']) ? $_POST['tb_table_name'] : '';

    if (fb_validate_table_name($tablename) && !empty($fields)) {
        $valid_cols = table_columns($tablename);
        $safe_fields = array_values(array_intersect($fields, $valid_cols));
        if (!empty($safe_fields)) {
            $q_table = fb_quote_identifier($tablename);
            $sql = "ALTER TABLE $q_table \n";
            $sql .= " ";
            $i = 0;
            foreach ($safe_fields as $row_field) {
                $sql .= ++$i > 1 ? ',' : ' ';
                $sql .= " DROP " . fb_quote_identifier($row_field) . "\n";
            }
            $sql .= ';';
            $add_flag = true;
        }
    }
}

//
// drop multi-tables from table (tb_droptables)
// author: valmor flores (https://github.com/valmorflores/)
//
if (isset($_POST['tb_droptables_doit']) && have_panel_permissions($s_login['user'], 'tb_delete', true)) {
    save_coldef('droptables');        
    // Data from confirmation form
    $tables = isset($_POST['tb_checked_tables']) && is_array($_POST['tb_checked_tables']) ? $_POST['tb_checked_tables'] : array();
    // Command
    $sql = "";
    foreach ($tables as $tablename) {
        if (fb_validate_table_name($tablename) && empty($s_tables[$tablename]['is_view'])) {
            $sql .= "DROP TABLE " . fb_quote_identifier($tablename) . ";\n";
        }
    }
    if ($sql !== '') {
        $add_flag = true;
    }
}


// 'Open All' button
if (isset($_POST['tb_table_open'])) {
    $s_tables = toggle_all_tables($s_tables, 'open');
}

// 'Close All' button
if (isset($_POST['tb_table_close'])) {
    $s_tables = toggle_all_tables($s_tables, 'close');
}

// deleting a subject is confirmed
if (isset($_POST['confirm_yes'])
&&  isset($_POST['confirm_subject'])
&&  isset($s_confirmations[$_POST['confirm_subject']])
&&  (($s_confirmations_perm = ($_POST['confirm_subject'] === 'table' ? 'tb_delete' : 'tb_modify')) !== '')
&&  have_panel_permissions($s_login['user'], $s_confirmations_perm, true)) {
    $sql = $s_confirmations[$_POST['confirm_subject']]['sql'];
    unset($s_confirmations[$_POST['confirm_subject']]);
}

// deleting a subject is canceled
if (isset($_POST['confirm_no'])
&&  isset($s_confirmations[$_POST['confirm_subject']])) {
    unset($s_confirmations[$_POST['confirm_subject']]);
}

// 
// perform the sql-statement in $sql
//
if ($sql != '') {
    if (DEBUG) {
        add_debug('$sql: '.$sql, __FILE__, __LINE__);
    }
    $trans = fbird_trans(TRANS_WRITE, $dbhandle);
    if (fbird_query($trans, $sql)) {
        fbird_commit($trans);
        $s_tables_valid = false;
        $s_create_table = '';
        $s_create_num = 0;
        $s_coldefs = array();
        $s_modify_col = '';
    } else {
        $fb_error = fbird_errmsg();
        fbird_rollback($trans);
        if (isset($mod_flag)  &&  $mod_flag == true) {
            $col_mod_flag = true;
        }
        if (isset($add_flag) &&  $add_flag == true) {
            $col_add_flag = true;
        }
    }
}

if (have_panel_permissions($s_login['user'], 'tb_show')) {

    // include the javascript for detail requests
    $js_stack .= js_request_details();

    //
    // Reload button from the tb_show panel
    //
    if (isset($_POST['tb_show_reload'])) {
        $s_tables_counts = (bool) get_request_data('tb_show_counts');
        $s_tables_cnames = (bool) get_request_data('tb_show_cnames');
        $s_tables_def = (bool) get_request_data('tb_show_def');
        $s_tables_comp = (bool) get_request_data('tb_show_comp');
        $s_tables_comment = (bool) get_request_data('tb_show_comments');
        $s_tables_valid = false;
    }

    $js_stack .= js_request_comment_area();
}

// init $s_domain for the columns form if necessary
if ($s_domains_valid == false  &&
    ($s_create_num > 0  ||  isset($col_add_flag))) {
    include_once './inc/domains.inc.php';

    $s_domains = get_domain_definitions($s_domains);
    $s_domains_valid = true;
}

// add javascript for the columns form
if ($s_connected === true  &&
    ($s_create_num > 0  ||  isset($col_add_flag))) {
    $js_stack .= js_collations($s_charsets)
               .js_request_table_columns();
}

//
// setup $s_tables[] and $s_fields[] if necessary 
//
if (($s_connected) && ($s_tables_valid == false)) {
    include_once './inc/get_tables.inc.php';
    if (get_tables($dbhandle)) {
        $s_tables_valid = true;
    }
}
 
//
// print out all the panels
//
$s_page = 'Tables';
$panels = $s_tables_panels;

// Input extra panel
// Open selectable tables
if (isset($_POST['btn_viewselectable'])) {
    $renderedSelectable = \FirebirdWebAdmin\View\PanelRenderer::render('tb_showselectable', get_defined_vars());
    echo $renderedSelectable['html'];
}

require './inc/script_end.inc.php';

//
// mark all tables as opened or closed in $s_tables
//
