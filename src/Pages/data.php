<?php
if (!function_exists('init_enter_values')) {
function init_enter_values($fields)
{
    $values = array();
    foreach ($fields as $field) {
        if (isset($field['default'])) {
            $values[] = $field['dsource'];
        } elseif (isset($field['comp'])) {
            $values[] = $field['csource'];
        } else {
            $values[] = '';
        }
    }

    return $values;
}
}

// Purpose        working with data (import/export, type in, ...)
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

require './inc/script_start.inc.php';
require_once './inc/foreign_keys.inc.php';
require_once './inc/DataForm.php';

//
// setup $s_tables[] and $s_fields[] if necessary 
//
if ($s_connected && $s_tables_valid == false) {
    include_once './inc/get_tables.inc.php';
    if (get_tables($dbhandle)) {
        $s_tables_valid = true;
    }
}

require './inc/handle_watchtable.inc.php';

//
// handle foreign key lookup configuration
//
$customize_changed = false;
if (isset($_POST['dt_column_config_save'])) {
    $column = get_request_data('dt_column_config_column');
    $table = get_request_data('dt_column_config_table');
    $fk_column = get_request_data('dt_column_config_fk_column');
    if ($fk_column == '') {
        unset($s_cust['fk_lookups'][$table][$column]);
        if (empty($s_cust['fk_lookups'][$table])) {
            unset($s_cust['fk_lookups'][$table]);
        }
    } else {
        $s_cust['fk_lookups'][$table][$column] = $fk_column;
    }
    $customize_changed = true;
}

// 
// handle the customize cookie settings
// when 'dt_(enter|edit)_(insert|ready|save|cancel)'-button was pushed
if (array_filter(array_keys($_POST), function($a) {return preg_match("/dt_(enter|edit)_(insert|ready|save|cancel)/", $a);} )) {
    if ((isset($_POST['dt_config_fk_lookup'])  &&  $s_cust['enter']['fk_lookup'] == false)  ||
        (!isset($_POST['dt_config_fk_lookup'])  &&  $s_cust['enter']['fk_lookup'] == true)) {

        // 'foreign key lookup'-setting is changed
        $s_cust['enter']['fk_lookup'] = isset($_POST['dt_config_fk_lookup']);
        $customize_changed = true;
    }

    if (isset($_POST['dt_enter_insert'])  ||  isset($_POST['dt_enter_ready'])) {
        if ((isset($_POST['dt_config_more'])  &&  $s_cust['enter']['another_row'] == false)  ||
            (!isset($_POST['dt_config_more'])  &&  $s_cust['enter']['another_row'] == true)) {

            // 'insert another row'-setting is changed
            $s_cust['enter']['another_row'] = isset($_POST['dt_config_more']);
            $customize_changed = true;
        }
    } else {
        if ((isset($_POST['dt_config_as_new'])  &&  $s_cust['enter']['as_new'] == false)  ||
            (!isset($_POST['dt_config_as_new'])  &&  $s_cust['enter']['as_new'] == true)) {

            // 'foreign key lookup'-setting is changed
            $s_cust['enter']['as_new'] = isset($_POST['dt_config_as_new']);
            $customize_changed = true;
        }
    }
}
if ($customize_changed == true) {
    set_customize_cookie($s_cust);
}

if (isset($s_edit_where)  && count($s_edit_where) > 0) {
    include './inc/handle_editdata.inc.php';
}

//
// select on the dt_enter-panel was pushed
//
if (isset($_POST['dt_enter_select'])) {
    $req_enter_name = get_request_data('dt_enter_name');
    if (fb_validate_table_name($req_enter_name) && isset($s_fields[$req_enter_name]) && is_array($s_fields[$req_enter_name])) {
        $s_enter_name = $req_enter_name;
        $s_fields = get_table_defaults_sources($s_enter_name, $s_fields);
        $s_fields = get_table_computed_sources($s_enter_name, $s_fields);

        $s_enter_values = init_enter_values($s_fields[$s_enter_name]);
    }
}

//
// the Insert button on the dt_enter-panel was pushed
//
if (have_panel_permissions($s_login['user'], 'dt_enter', true)
&&  isset($_POST['dt_enter_insert'])) {

    // the origin types of domain-based columns are needed
    if (!$s_domains_valid) {
        include_once './inc/domains.inc.php';

        $s_domains = get_domain_definitions($s_domains);
        $s_domains_valid = true;
    }

    // needed for the have_active_trigger() check
    include_once './inc/triggers.inc.php';
    if ($s_triggers_valid == false) {
        $s_triggers = get_triggers($s_triggers);
        $s_triggers_valid = true;
    }

    $idx = 0;
    $bindargs = $cols = $s_enter_values = array();
    foreach ($s_fields[$s_enter_name] as $field) {
        if (isset($field['comp'])) {
            $s_enter_values[] = $field['csource'];
            ++$idx;
            continue;
        }

        if (isset($_FILES['dt_enter_file_'.$idx])  &&
            !empty($_FILES['dt_enter_file_'.$idx]['name'])) {
            $value = $_FILES['dt_enter_file_'.$idx];
            $s_enter_values[] = $value;
        } else {
            $value = get_request_data('dt_enter_field_'.$idx);
            $s_enter_values[] = $value;
        }

        // type of the field or the origin type of a domain-based field
        $type = !isset($field['domain']) ? $field['type'] : $s_domains[$field['type']]['type'];

        // take care for autoincrement fields implemented with before insert trigger and generator
        if ($idx == 0  &&  $value === ''  &&
            in_array($type, array('INTEGER', 'BIGINT', 'SMALLINT'))  &&
            isset($field['notnull'])  &&  $field['notnull'] == 'Yes'  &&
            have_active_trigger($s_triggers, $s_enter_name, 'before', 'insert')) {
            ++$idx;
            continue;
        }

        if ($type === 'BLOB') {
            // blob from file-upload
            if (is_array($value)  &&  !empty($value['name'])) {
                $bfname = $value['tmp_name'];
                $bfhandle = fopen($bfname, 'r') or die('cannot open file '.$bfname);
                $bstr = fbird_blob_import($dbhandle, $bfhandle);
                fclose($bfhandle);
                $bindargs[] = $bstr;
            }
            // blob from textarea
            elseif (is_string($value) && $value !== '') {
                $bhandle = fbird_blob_create($dbhandle) or die('cannot create blob: '.__FILE__.', '.__LINE__);
                fbird_blob_add($bhandle, html_to_fb_charset($value));
                $bstr = fbird_blob_close($bhandle);
                $bindargs[] = $bstr;
            } else {
                $bindargs[] = null;
            }
        } else {
            $bindargs[] = \FirebirdWebAdmin\Database\SystemTableHelper::normalizeScalarEditValue(
                $value,
                (string) $type,
                !empty($field['notnull'])
            );
        }
        $cols[] = $field['name'];
        ++$idx;
    }

    if (count($cols) > 0) {
        $fb_error = insert_row($s_enter_name, $cols, $bindargs);

        if (empty($fb_error)) {
            $s_watch_buffer = '';
            $s_enter_values = $s_cust['enter']['another_row'] == false
                ? array()
                : init_enter_values($s_fields[$s_enter_name]);
        }
    }
}

//
// the Ready button on the dt_enter-panel was pushed
//
if (isset($_POST['dt_enter_ready'])  ||
    (isset($_POST['dt_enter_insert'])  &&  $s_cust['enter']['another_row'] == false  &&  empty($fb_error))) {
    $s_enter_name = '';
    $s_enter_values = array();
}

//
// the Export button on the csv-panel was pushed
//
if (have_panel_permissions($s_login['user'], 'dt_export', true)) {
    include_once './inc/export.inc.php';

    if (empty($s_export) || empty($s_export['format'])) {
        $defaults = get_export_defaults();
        if (isset($s_export['source']) && is_array($s_export['source'])) {
            $defaults['source'] = array_merge($defaults['source'], $s_export['source']);
        }
        $s_export = $defaults;
    }

    // set default values for general options and selected format options
    if (isset($_POST['dt_export_defaults'])) {
        $s_export = set_export_defaults($s_export['format'], $s_export);
    }

    if (isset($_POST['dt_export_doit'])) {
        $s_export = get_export_form_data($s_export);
        list($error, $warning) = check_export_form_data($s_export);

        if (empty($error) && $s_export['source']['option'] == 'query'
            && is_array($SQL_DISABLE) && count($SQL_DISABLE) > 0
            && ($s_login['user'] != 'SYSDBA' || SYSDBA_GET_ALL === false)
        ) {
            foreach (split_sql_statements((string) $s_export['source']['query']) as $q_line) {
                $matched = is_sql_command_disabled($q_line, $SQL_DISABLE);
                if ($matched !== false) {
                    $error = sprintf($ERRORS['DISABLED_CMD'], htmlspecialchars($matched, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                    break;
                }
            }
        }

        if (empty($error)  &&  empty($warning)) {

            // display result in an iframe by iframe_content.php
            if ($s_export['target']['option'] == 'screen') {

                // remove pending export-jobs from session
                $s_iframejobs = array_filter($s_iframejobs, function ($a) {
                    return $a['job'] != 'export';
                });

                $iframekey_export = bin2hex(random_bytes(16));
                $s_iframejobs[$iframekey_export] = array('job' => 'export',
                                                         'data' => $s_export,
                                                         'timestamp' => time(), );
            }

            // write result into a file
            else {
                $filename = export_filename($s_export);
                send_export_headers(get_export_mimetype($s_export['format']), $filename);

                export_data($s_export);

                // if we don't stop the execution, the client will download 
                // all the html from the panels ...
                globalize_session_vars();
                exit();
            }
        }
    }

    $js_stack .= js_data_export();
}

//
// the Import button on the csv-panel was pushed
//
if (have_panel_permissions($s_login['user'], 'dt_import', true)
&&  isset($_POST['dt_import_doit'])) {

    // import empty values as NULL option
    $s_csv['import_null'] = isset($_POST['dt_import_null']) ? true : false;

    if ($_POST['dt_import_table'] == '' || !fb_validate_table_name($_POST['dt_import_table'])) {
        $warning .= $WARNINGS['SELECT_TABLE_FIRST'];
    } elseif (isset($_FILES['dt_import_file']['name'])
        &&  $_FILES['dt_import_file']['name'] == '') {
        $warning .= $WARNINGS['SELECT_FILE_FIRST'];
    } elseif (!isset($_FILES['dt_import_file']['tmp_name']) || !is_uploaded_file($_FILES['dt_import_file']['tmp_name'])) {
        $warning .= $WARNINGS['SELECT_FILE_FIRST'];
    } else {
        $ifile = $_FILES['dt_import_file']['tmp_name'];
        $itable = (string) $_POST['dt_import_table'];
        $dialect = isset($s_login['dialect']) ? (int) $s_login['dialect'] : 3;
        $plan = \FirebirdWebAdmin\Database\CsvImportPlanner::buildPlan(
            $itable,
            isset($s_fields[$itable]) && is_array($s_fields[$itable]) ? array_values($s_fields[$itable]) : array(),
            (bool) $s_csv['import_null'],
            $dialect
        );
        if ($plan === null) {
            $warning .= $WARNINGS['SELECT_TABLE_FIRST'];
        } else {
            $ihandle = fopen($ifile, 'r') or die('Error opening uploaded import file');
            $sql = $plan['sql'];
            $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

            $csv_cnt = 0;
            while (($rawData = fgetcsv($ihandle, MAX_CSV_LINE, ',', '"', '')) !== false) {
                $data = \FirebirdWebAdmin\Database\CsvImportPlanner::prepareRow(
                    $rawData,
                    $plan['columnCount'],
                    $plan['nullableIndices']
                );
                if ($data === null) {
                    continue;
                }

                // handle text blobs aligned to included column indices
                foreach ($plan['blobIndices'] as $idx) {
                    if ($data[$idx] === null || $data[$idx] === '') {
                        $data[$idx] = null;
                    } else {
                        $blob_handle = fbird_blob_create($dbhandle) or fb_error(__FILE__, __LINE__);
                        fbird_blob_add($blob_handle, $data[$idx]);
                        $data[$idx] = fbird_blob_close($blob_handle) or fb_error(__FILE__, __LINE__);
                    }
                }

                fbird_execute($query, ...$data)
                    or $fb_error = fb_error(__FILE__, __LINE__, $sql);

                // an error occurs during the import
                if (!empty($fb_error)) {
                    break;
                }
                ++$csv_cnt;
            }
            fbird_free_query($query);
            fclose($ihandle);
            $sql = '';

            // cleanup the watchtable output buffer
            $s_watch_buffer = '';

            $message .= sprintf(
                $MESSAGES['CSV_IMPORT_COUNT'],
                $csv_cnt,
                htmlspecialchars($itable, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            );
        }
    }
}

$js_stack .= js_request_column_config_form();

//
// print out all the panels
//
$s_page = 'Data';
$panels = $s_data_panels;

require './inc/script_end.inc.php';
