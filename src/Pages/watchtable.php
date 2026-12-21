<?php
if (!function_exists('init_edit_values')) {
function init_edit_values($edit_where, $fields)
{
    $values = array();

    $quoted_table = fb_quote_identifier($edit_where['table']);
    if ($quoted_table === false) {
        return $values;
    }

    $parsed = isset($edit_where['parsed'])
        ? $edit_where['parsed']
        : fb_parse_simple_where($edit_where['where'], table_columns($edit_where['table']));
    if ($parsed === false) {
        return $values;
    }

    $sql = 'SELECT * FROM '.$quoted_table.' WHERE '.$parsed['sql'];
    $query = fbird_prepare($GLOBALS['dbhandle'], $sql) or fb_error();
    $res = fbird_execute($query, ...$parsed['params']) or fb_error();
    if ($row = fbird_fetch_assoc($res, IBASE_FETCH_BLOBS)) {
        fbird_free_result($res);
        foreach ($fields as $field) {
            if (isset($field['comp'])) {
                $values[] = $field['csource'];
            } else {
                $val = $row[$field['name']];
                if (is_string($val)) {
                    $val = fb_to_html_charset($val);
                }
                $values[] = $val;
            }
        }
    } else {
        $GLOBALS['fb_error'] = "Query didn't return a result: ".htmlspecialchars($sql, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    fbird_free_query($query);

    return $values;
}
}


// Purpose        handling for the navigation elements on the watchtable-panel
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


// do not overwrite $s_referer in script_start.inc.php
$no_session_referer = true;

require './inc/script_start.inc.php';
require_once './inc/array_functions.inc.php';

if ($s_connected) {
    $dbhandle = db_connect()
         or fb_error();
}

if ($s_connected && !empty($s_wt['table']) && fb_validate_table_name($s_wt['table'])) {
    $wt_columns = table_columns($s_wt['table']);

    // handle the paging navigation
    if (isset($_GET['go'])) {
        switch ($_GET['go']) {
            case 'start' :
                $s_wt['start'] = 1;
                break;
            case 'prev' :
                $s_wt['start'] = max(1, (int) $s_wt['start'] - (int) $s_wt['rows']);
                break;
            case 'next' :
                $s_wt['start'] = max(1, (int) $s_wt['start'] + (int) $s_wt['rows']);
                break;
            default :
                $s_wt['start'] = max(1, (int) $_GET['go']);
        }
    }

    // ordering by the column headlines
    elseif (isset($_GET['order'])) {
        $req_order = $_GET['order'];
        if (in_array($req_order, $wt_columns, true)) {
            if ($s_wt['order'] == $req_order) {
                $s_wt['direction'] = ($s_wt['direction'] == 'ASC') ? 'DESC' : 'ASC';
            } else {
                $s_wt['order'] = $req_order;
                $s_wt['direction'] = 'ASC';
            }
            $s_wt['start'] = 1;
        }
    }

    // editing of a dataset is requested
    elseif (isset($_GET['edit']) && !empty($s_wt['edit']) && verify_csrf_token(isset($_GET['csrf']) ? $_GET['csrf'] : '')) {
        $edit_where_raw = get_request_data('edit', 'GET');
        $parsed_where = fb_parse_simple_where($edit_where_raw, $wt_columns);
        if ($parsed_where !== false) {
            $s_edit_idx = ($s_edit_idx > 0) ? get_max_key($s_edit_where) + 1 : 1;
            $target_panels = get_panel_array($s_referer);
            $pname = 'dt_edit'.$s_edit_idx;
            $instance = ($s_edit_idx > 1) ? "($s_edit_idx) " : '';
            $ptitle = sprintf($dt_strings['EditFrom'], $instance, $s_wt['table']);
            ${$target_panels}[] = array($pname, $ptitle, 'open');
            $pos = get_panel_index($$target_panels, $pname);
            $$target_panels = array_moveto_top($$target_panels, $pos);

            $s_edit_where[$s_edit_idx] = array('where' => $edit_where_raw,
                                               'parsed' => $parsed_where,
                                               'table' => $s_wt['table'], );
            $s_fields = get_table_computed_sources($s_wt['table'], $s_fields);
            $s_edit_values[$s_edit_idx] = init_edit_values($s_edit_where[$s_edit_idx], $s_fields[$s_wt['table']]);
        }
    }

    // deleting of a dataset is requested
    elseif (isset($_GET['del']) && !empty($s_wt['delete']) && verify_csrf_token(isset($_GET['csrf']) ? $_GET['csrf'] : '')) {
        $where = get_request_data('del', 'GET');
        $parsed_where = fb_parse_simple_where($where, $wt_columns);
        if ($parsed_where !== false) {
            $quoted_table = fb_quote_identifier($s_wt['table']);
            $sql = 'DELETE FROM '.$quoted_table.' WHERE '.$parsed_where['sql'];

            if ($s_cust['askdel'] == true) {
                $s_delete_idx = ($s_delete_idx > 0) ? get_max_key($s_confirmations['row']) + 1 : 1;
                $target_panels = get_panel_array($s_referer);
                $pname = 'dt_delete'.$s_delete_idx;
                $ptitle = 'Delete';
                $ptitle .= ($s_delete_idx > 1) ? " ($s_delete_idx) " : ' ';
                $ptitle .= 'from table '.$s_wt['table'];
                ${$target_panels}[] = array($pname, $ptitle, 'open');
                $pos = get_panel_index($$target_panels, $pname);
                $$target_panels = array_moveto_top($$target_panels, $pos);

                $s_confirmations['row'][$s_delete_idx] =
                     array('msg' => sprintf($MESSAGES['CONFIRM_ROW_DELETE'], $s_wt['table'], htmlspecialchars($where, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
                           'sql' => $sql,
                           'params' => $parsed_where['params'], );
            } else {
                $query = fbird_prepare($dbhandle, $sql);
                if ($query === false || !fbird_execute($query, ...$parsed_where['params'])) {
                    $fb_error = fbird_errmsg();
                }
                if (is_resource($query)) {
                    fbird_free_query($query);
                }

                // cleanup the watchtable output buffer
                $s_watch_buffer = '';
            }
        }
    }
}
// cleanup the watchtable output buffer
if (isset($_GET['go'])  ||  isset($_GET['order'])) {
    $s_watch_buffer = '';

    $s_cust['wt'][$s_login['database']] = array('table' => $s_wt['table'],
                                                'start' => $s_wt['start'],
                                                'order' => $s_wt['order'],
                                                'dir' => $s_wt['direction'], );
    set_customize_cookie($s_cust);
}

globalize_session_vars();

if (!empty($dbhandle)) {
    fbird_close($dbhandle);
}

$redirectUrl = url_session($s_referer, false);
if (!empty($GLOBALS['fbwa_slim_request'])) {
    $GLOBALS['fbwa_redirect_target'] = $redirectUrl;
    return;
}

header('Location: ' . $redirectUrl);
exit;

//
// return the initial field values when editing a dataset
//
