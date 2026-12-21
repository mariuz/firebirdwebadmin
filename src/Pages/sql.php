<?php
if (!function_exists('get_result_table')) {
function get_result_table($result, $fieldinfo, $idx)
{
    $headers = array();
    foreach (array_keys($result[0]) as $col_name) {
        $headers[] = fb_escape_html($col_name);
    }

    $table = '<table class="table table-bordered table-hover" id="resulttable_'.$idx."\">\n"
            ."   <thead><tr align=\"left\">\n"
            .'      <th>'.implode('</th><th>', $headers)."</th>\n"
            ."   </tr></thead>\n";

    foreach ($result as $row) {
        $table .= "   <tr>\n";
        $nr = 0;
        foreach ($row as $val) {
            if ($val === null) {
                $val = '<i>NULL</i>';
            } elseif (is_array($val) && !empty($val['__is_binary_blob'])) {
                $val = '<i>BLOB</i>';
            } elseif (is_array($val) && array_key_exists('__blob_text', $val)) {
                $val = fb_escape_html(trim((string) $val['__blob_text']));
            } elseif (isset($fieldinfo[$nr]['type']) && $fieldinfo[$nr]['type'] == 'BLOB' && !empty($val)) {
                $val = '<i>BLOB</i>';
            } else {
                $val = fb_escape_html(trim((string) $val));
            }
            $table .= '      <td>&nbsp;'.$val."</td>\n";
            ++$nr;
        }
        $table .= "   </tr>\n";
    }

    $table .= "</table>\n";

    return $table;
}

//
// build an export button for the sql_output panel
//
function sql_export_button($idx)
{
    global $button_strings;

    $name = 'sql_export_'.$idx;

    return sprintf('<input type="submit" class="btn btn-success" name="%s" value="%s"><br>', $name, $button_strings['Export'])."\n";
}

//
// get informations for the fields of a result set, including BLOB subtypes
//
function get_field_info($res, $trans = null)
{
    global $dbhandle;

    $info = array();
    $num = fbird_num_fields($res);
    $blob_lookups = array();

    for ($i = 0; $i < $num; ++$i) {
        $field = fbird_field_info($res, $i);
        $field['blob_subtype'] = null;
        if (isset($field['type']) && $field['type'] == 'BLOB' && !empty($field['relation']) && !empty($field['name'])) {
            $blob_lookups[$i] = array(
                'relation' => trim($field['relation']),
                'name' => trim($field['name']),
            );
        }
        $info[] = $field;
    }

    if (!empty($blob_lookups) && (is_resource($trans) || is_resource($dbhandle))) {
        $conditions = array();
        foreach ($blob_lookups as $lookup) {
            $rel = fb_escape_string($lookup['relation']);
            $col = fb_escape_string($lookup['name']);
            $conditions[] = "(RF.RDB\$RELATION_NAME = '{$rel}' AND RF.RDB\$FIELD_NAME = '{$col}')";
        }
        $meta_sql = 'SELECT TRIM(RF.RDB$RELATION_NAME) AS REL_NAME, TRIM(RF.RDB$FIELD_NAME) AS FLD_NAME, F.RDB$FIELD_SUB_TYPE AS SUB_TYPE'
                  . ' FROM RDB$RELATION_FIELDS RF'
                  . ' INNER JOIN RDB$FIELDS F ON F.RDB$FIELD_NAME = RF.RDB$FIELD_SOURCE'
                  . ' WHERE ' . implode(' OR ', $conditions);
        $link = is_resource($trans) ? $trans : $dbhandle;
        $meta_res = @fbird_query($link, $meta_sql);
        if (is_resource($meta_res)) {
            $subtypes = array();
            while ($mrow = fbird_fetch_object($meta_res)) {
                $key = trim($mrow->REL_NAME) . '.' . trim($mrow->FLD_NAME);
                $subtypes[$key] = isset($mrow->SUB_TYPE) ? (int) $mrow->SUB_TYPE : 0;
            }
            fbird_free_result($meta_res);

            foreach ($blob_lookups as $idx => $lookup) {
                $key = $lookup['relation'] . '.' . $lookup['name'];
                if (array_key_exists($key, $subtypes)) {
                    $info[$idx]['blob_subtype'] = $subtypes[$key];
                }
            }
        }
    }

    return $info;
}

//
// Resolve a BLOB column value on the SQL page: convert text BLOBs (SUB_TYPE 1 or
// printable text expressions) to text, while keeping binary BLOBs as a BLOB marker.
//
function resolve_sql_blob_value($trans, $blob_id, $subtype = null, $max_bytes = 65536)
{
    if ($blob_id === null || $blob_id === '') {
        return $blob_id;
    }

    // Explicitly binary BLOB (SUB_TYPE 0 or non-text subtype)
    if ($subtype !== null && $subtype !== 1) {
        return array('__is_binary_blob' => true);
    }

    $blob_info = @fbird_blob_info($trans, $blob_id);
    if ($blob_info === false) {
        return array('__is_binary_blob' => true);
    }

    $blob_length = isset($blob_info[0]) ? (int) $blob_info[0] : 0;
    if ($blob_length === 0) {
        return array('__blob_text' => '');
    }

    // For unknown subtype (e.g. CAST expression), skip oversized blobs
    if ($subtype === null && $blob_length > $max_bytes) {
        return array('__is_binary_blob' => true);
    }

    $blob_handle = @fbird_blob_open($trans, $blob_id);
    if ($blob_handle === false) {
        return array('__is_binary_blob' => true);
    }

    $read_limit = min($blob_length, $max_bytes);
    $content = '';
    $remaining = $read_limit;
    while ($remaining > 0) {
        $chunk = @fbird_blob_get($blob_handle, min($remaining, 8192));
        if ($chunk === false || $chunk === '') {
            break;
        }
        $content .= $chunk;
        $remaining -= strlen($chunk);
    }
    fbird_blob_close($blob_handle);

    if ($subtype === null && !is_text_blob_content($content)) {
        return array('__is_binary_blob' => true);
    }

    if ($blob_length > $max_bytes) {
        $content .= '...';
    }

    return array('__blob_text' => $content);
}
}

// Purpose        perform sql commands/scripts on the selected database
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


require './inc/script_start.inc.php';
require_once './inc/foreign_keys.inc.php';
require './inc/handle_watchtable.inc.php';
require_once './inc/DataForm.php';

if (isset($s_edit_where)  &&  count($s_edit_where) > 0) {
    include './inc/handle_editdata.inc.php';
}

//
// if the sql_enter-panel is open, get the content for the textarea
//
if (have_panel_permissions($s_login['user'], 'sql_enter')) {
    $sql_script = isset($s_sql_buffer[$s_sql_pointer]) ? $s_sql_buffer[$s_sql_pointer] : '';

    if (isset($_POST['sql_script'])) {
        $sql_script = get_request_data('sql_script');

        if (SQL_MAXSAVE == 0 || substr_count($sql_script, "\n") <= SQL_MAXSAVE) {
            $s_sql_buffer[$s_sql_pointer] = $sql_script;
        } else {
            unset($s_sql_buffer[$s_sql_pointer]);
        }
    }

    // load file into the textarea
    if (isset($_POST['sql_load'])  &&
        is_uploaded_file($_FILES['sql_file']['tmp_name'])) {
        $sql_script = implode('', file($_FILES['sql_file']['tmp_name']));

        if (SQL_MAXSAVE == 0 || substr_count($sql_script, "\n") <= SQL_MAXSAVE) {
            $s_sql_buffer[$s_sql_pointer] = $sql_script;
        } else {
            unset($s_sql_buffer[$s_sql_pointer]);
        }
    }

    // read and execute a sql file
    if (isset($_POST['sql_execute'])  &&
        is_uploaded_file($_FILES['sql_file']['tmp_name'])) {
        $sql_script = implode('', file($_FILES['sql_file']['tmp_name']));
    }

    // get the query plan
    if (isset($_POST['sql_plan']) && $s_connected == true) {
        if (is_array($SQL_DISABLE) && count($SQL_DISABLE) > 0
            && ($s_login['user'] != 'SYSDBA' || SYSDBA_GET_ALL === false)
        ) {
            foreach (split_sql_statements($sql_script) as $plan_line) {
                $matched = is_sql_command_disabled($plan_line, $SQL_DISABLE);
                if ($matched !== false) {
                    $error = sprintf($ERRORS['DISABLED_CMD'], htmlspecialchars($matched, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                    break;
                }
            }
        }
        if (empty($error)) {
            $sql = "SET PLAN ON;\n".$sql_script.";\n";
            list($binary_output, $binary_error) = isql_execute($sql, $s_login['user'], $s_login['password'], $s_login['database'], $s_login['host']);

            if (isset($binary_output[1])  &&  substr($binary_output[1], 0, 4) == 'PLAN') {
                $binary_output = array_slice($binary_output, 0, 2);
            }
            $plan_flag = true;
        }
    }

    if (isset($_GET['buf'])) {
        if ($_GET['buf'] == 'next') {
            $s_sql_pointer = ($s_sql_pointer < SQL_HISTORY_SIZE - 1) ? $s_sql_pointer + 1 : 0;
        } elseif ($_GET['buf'] == 'prev') {
            $s_sql_pointer = ($s_sql_pointer == 0) ? SQL_HISTORY_SIZE - 1 : $s_sql_pointer - 1;
        }
        $s_sql['buffer'] = '';
        $s_sql['more'] = false;
        $sql_script = isset($s_sql_buffer[$s_sql_pointer]) ? $s_sql_buffer[$s_sql_pointer] : '';
    }

    if (isset($_POST['sql_go'])) {
        if (isset($_POST['sql_pointer'])
        &&  abs((int) $_POST['sql_pointer']) < SQL_HISTORY_SIZE) {
            $s_sql_pointer = abs((int) $_POST['sql_pointer']);
        } else {
            $s_sql_pointer = 0;
        }
        $s_sql['buffer'] = '';
        $sql_script = isset($s_sql_buffer[$s_sql_pointer]) ? $s_sql_buffer[$s_sql_pointer] : '';
    }

    // include the javascript for sql-buffer requests
    $js_stack .= js_request_sql_buffer();
}

//
// script is called from the enter command form
//
if (isset($_POST['sql_run'])  ||
    isset($_POST['sql_display_all'])  ||
    isset($_POST['sql_execute'])) {
    if (!have_panel_permissions($s_login['user'], 'sql_enter')) {
        exit();
    }

    $isql_flag = false;

    // remove empty lines from userinput and put the statements into $lines[]
    if (isset($_POST['sql_run'])  ||
        isset($_POST['sql_execute'])) {
        $lines = split_sql_statements($sql_script);

        foreach ($lines as $cmd) {
            // execute the whole script through isql, if it contains CREATE DATABASE or CREATE SCHEMA
            if (preg_match('/^CREATE\s+(DATABASE|SCHEMA)\b/i', $cmd)) {
                $isql_flag = true;
            }

            // empty the sql buffer if the script contains one or more select statements
            if (strncasecmp('select', $cmd, 6) == 0) {
                $s_sql['buffer'] = '';
            }
        }

        // make sure that there are no disabled commands in the script
        if (is_array($SQL_DISABLE)  &&  count($SQL_DISABLE) > 0
        &&  ($s_login['user'] != 'SYSDBA'  || SYSDBA_GET_ALL === false)) {
            foreach ($lines as $line) {
                $matched = is_sql_command_disabled($line, $SQL_DISABLE);
                if ($matched !== false) {
                    $error = sprintf($ERRORS['DISABLED_CMD'], htmlspecialchars($matched, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                    break;
                }
            }
        }
        $s_sql['queries'] = $lines;
    }

    // 'display all'
    else {
        $lines = $s_sql['queries'];
    }

    // execute command/script by isql
    if ($isql_flag === true  &&  empty($error)) {
        list($binary_output, $binary_error) = isql_execute($sql_script);

        $s_sql['buffer'] = '';
        array_shift($binary_output);      // discard the first line
        foreach ($binary_output as $line) {
            $s_sql['buffer'] .= nl2br(str_replace(' ', '&nbsp;', fb_escape_html($line)))."<br>\n";
        }
    }

    // perform the query(s) by fbird_query()
    elseif ($s_connected == true  &&  empty($error)) {
        $s_sql['more'] = false;
        $results = array();
        foreach ($lines as $lnr => $cmd) {
            $cnt = 0;
            $trans = fbird_trans(TRANS_WRITE, $dbhandle);
            $res = @fbird_query($trans, html_to_fb_charset($cmd));
            if ($res === false) {
                $fb_error = fbird_errmsg();
                fbird_rollback($trans);
                continue;
            }

            // if sql_output-panel is open
            $idx = get_panel_index($s_sql_panels, 'sql_output');
            if ($s_sql_panels[$idx][2] == 'open') {

                // if the query has result rows
                if (is_resource($res) && @fbird_num_fields($res) > 0) {
                    $fieldinfo[$lnr] = get_field_info($res, $trans);

                    // save the rows for the output in the sql_output panel
                    while ($row = fbird_fetch_object($res)) {
                        $row_vars = get_object_vars($row);
                        $col_nr = 0;
                        foreach ($row_vars as $col_key => $col_val) {
                            if ($col_val !== null && isset($fieldinfo[$lnr][$col_nr]['type']) && $fieldinfo[$lnr][$col_nr]['type'] == 'BLOB') {
                                $subtype = isset($fieldinfo[$lnr][$col_nr]['blob_subtype']) ? $fieldinfo[$lnr][$col_nr]['blob_subtype'] : null;
                                $row_vars[$col_key] = resolve_sql_blob_value($trans, $col_val, $subtype);
                            }
                            ++$col_nr;
                        }
                        $results[$lnr][] = $row_vars;
                        ++$cnt;
                        if ($cnt >= SHOW_OUTPUT_ROWS
                        &&  !isset($_POST['sql_display_all'])) {
                            $s_sql['more'] = true;
                            break;
                        }
                    }
                    fbird_free_result($res);
                }
            }
            fbird_commit($trans);
        }
    }

    // cleanup the watchtable output buffer
    $s_watch_buffer = '';
}

//
// process the export buttons from the sql_enter panel
//
if ($_SERVER['REQUEST_METHOD'] == 'POST'  &&  !empty($_POST)) {
    foreach (array_keys($_POST) as $name) {
        if (preg_match('/sql_export_([0-9]+)/', $name, $matches)
        &&  isset($s_sql['queries'][$matches[1]])) {

            // set export parameters
            $s_export['source'] = array('option' => 'query',
                                        'query' => $s_sql['queries'][$matches[1]], );

            // make sure the export-panel is open
            $idx = get_panel_index($s_data_panels, 'dt_export');
            $s_data_panels[$idx][2] = 'open';

            // goto the export-panel
            globalize_session_vars();
            if (!empty($GLOBALS['fbwa_slim_request'])) {
                $GLOBALS['fbwa_redirect_target'] = url_session('data.php#dt_export', false);
                return;
            }
            redirect(url_session('data.php#dt_export', false));
        }
    }
}

//
// print out all the panels
//
$s_page = 'SQL';
$panels = $s_sql_panels;

require './inc/script_end.inc.php';

//
// build a result table for an 'select' from the sql_enter panel
//
