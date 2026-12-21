<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use Twig\Environment;

/**
 * Renders migrated FirebirdWebAdmin panels via Twig 3 templates under templates/panels/.
 */
final class PanelRenderer
{
    /**
     * Panels migrated to Twig 3 templates.
     *
     * @var list<string>
     */
    public const TWIG_PANELS = [
        'confirm',
        'db_login',
        'db_create',
        'db_delete',
        'db_meta',
        'db_systable',
        'sql_enter',
        'sql_output',
        'adm_server',
        'adm_dbstat',
        'adm_backup',
        'adm_restore',
        'adm_gfix',
        'tb_show',
        'tb_showselectable',
        'tb_dropfields',
        'tb_droptables',
        'tb_create',
        'tb_modify',
        'tb_delete',
        'tb_watch',
        'dt_enter',
        'dt_edit',
        'dt_import',
        'dt_export',
        'usr_user',
        'usr_role',
        'acc_index',
        'acc_gen',
        'acc_trigger',
        'acc_proc',
        'acc_domain',
        'acc_view',
        'acc_exc',
        'acc_udf',
    ];

    public static function supports(string $panelName): bool
    {
        return in_array($panelName, self::TWIG_PANELS, true);
    }

    /**
     * Render a confirmation panel via templates/panels/confirm.html.twig.
     *
     * @param array<string, mixed> $vars
     */
    public static function renderConfirm(string $subject, string $instance, array $vars, ?Environment $twig = null): string
    {
        $env = $twig ?? TwigFactory::create();

        return $env->render('panels/confirm.html.twig', self::buildConfirmContext($subject, $instance, $vars));
    }

    /**
     * Render a supported panel by name via Twig 3.
     *
     * @param array<string, mixed> $vars
     * @return array{html: string, js: string}
     */
    public static function render(string $panelName, array $vars, ?Environment $twig = null): array
    {
        $env = $twig ?? TwigFactory::create();
        $actionUrl = self::actionUrl();

        switch ($panelName) {
            case 'confirm':
                $subject = (string) ($vars['subject'] ?? '');
                $instance = (string) ($vars['instance'] ?? '');
                return [
                    'html' => $env->render('panels/confirm.html.twig', self::buildConfirmContext($subject, $instance, $vars)),
                    'js' => '',
                ];

            case 'db_login':
                $dbStrings = is_array($vars['db_strings'] ?? null) ? $vars['db_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sLogin = is_array($vars['s_login'] ?? null) ? $vars['s_login'] : [];
                $dbfiles = is_array($vars['dbfiles'] ?? null) ? $vars['dbfiles'] : [];
                $serverTypes = is_array($vars['server_types'] ?? null) ? $vars['server_types'] : [];

                $dbFieldHtml = count($dbfiles) === 0
                    ? get_textfield('db_login_database', '35', '128', $sLogin['database'] ?? '')
                    : get_selectlist('db_login_database', $dbfiles, $sLogin['database'] ?? '', true);

                return [
                    'html' => $env->render('panels/db_login.html.twig', [
                        'action_url' => $actionUrl,
                        'labels' => $dbStrings,
                        'buttons' => $buttonStrings,
                        'connected' => !empty($vars['s_connected']),
                        'database_field_html' => $dbFieldHtml,
                        'host_field_html' => get_textfield('db_login_host', '35', '128', $sLogin['host'] ?? ''),
                        'user_field_html' => get_textfield('db_login_user', 35, 31, $sLogin['user'] ?? ''),
                        'password_field_html' => get_textfield('db_login_password', 35, 32, '', 'password'),
                        'role_field_html' => get_textfield('db_login_role', 28, 32, $sLogin['role'] ?? ''),
                        'cache_field_html' => get_textfield('db_login_cache', 5, 5, $sLogin['cache'] ?? ''),
                        'charset_field_html' => get_charset_select('db_login_charset', $sLogin['charset'] ?? ''),
                        'dialect_field_html' => get_selectlist('db_login_dialect', [1, 3], $sLogin['dialect'] ?? 3, true),
                        'server_field_html' => get_selectlist('db_login_server', $serverTypes, $sLogin['server'] ?? '', true),
                    ]),
                    'js' => '',
                ];

            case 'db_create':
                $dbStrings = is_array($vars['db_strings'] ?? null) ? $vars['db_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $pagesizes = is_array($vars['pagesizes'] ?? null) ? $vars['pagesizes'] : [];

                return [
                    'html' => $env->render('panels/db_create.html.twig', [
                        'action_url' => $actionUrl,
                        'labels' => $dbStrings,
                        'buttons' => $buttonStrings,
                        'create_db' => (string) ($vars['s_create_db'] ?? ''),
                        'create_host' => (string) ($vars['s_create_host'] ?? ''),
                        'create_user' => (string) ($vars['s_create_user'] ?? ''),
                        'password_stars' => password_stars($vars['s_create_pw'] ?? ''),
                        'pagesize_select_html' => get_selectlist('db_create_pagesize', $pagesizes, $vars['s_create_pagesize'] ?? 4096, true),
                        'charset_select_html' => get_charset_select('db_create_charset', $vars['s_create_charset'] ?? 'NONE'),
                    ]),
                    'js' => '',
                ];

            case 'db_delete':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['database'])) {
                    return [
                        'html' => $env->render('panels/db_delete.html.twig', [
                            'confirm' => self::buildConfirmContext('database', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $dbStrings = is_array($vars['db_strings'] ?? null) ? $vars['db_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sDeleteDb = is_array($vars['s_delete_db'] ?? null) ? $vars['s_delete_db'] : [];
                $dbfiles = is_array($vars['dbfiles'] ?? null) ? $vars['dbfiles'] : [];

                return [
                    'html' => $env->render('panels/db_delete.html.twig', [
                        'action_url' => $actionUrl,
                        'labels' => $dbStrings,
                        'buttons' => $buttonStrings,
                        'delete_db' => [
                            'database' => (string) ($sDeleteDb['database'] ?? ''),
                            'host' => (string) ($sDeleteDb['host'] ?? ''),
                            'user' => (string) ($sDeleteDb['user'] ?? ''),
                        ],
                        'database_select_html' => count($dbfiles) > 0
                            ? get_selectlist('db_delete_database', $dbfiles, $sDeleteDb['database'] ?? '', true)
                            : '',
                        'password_stars' => password_stars($sDeleteDb['password'] ?? ''),
                    ]),
                    'js' => '',
                ];

            case 'db_meta':
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sCust = is_array($vars['s_cust'] ?? null) ? $vars['s_cust'] : [];
                $iframeKey = (string) ($vars['iframekey_meta'] ?? '');

                return [
                    'html' => $env->render('panels/db_meta.html.twig', [
                        'connected' => !empty($vars['s_connected']),
                        'action_url' => $actionUrl,
                        'iframe_url' => url_session('./iframe_content.php?key=' . $iframeKey, false),
                        'iframe_height' => $sCust['iframeheight'] ?? 300,
                        'save_label' => (string) ($buttonStrings['Save'] ?? 'Save'),
                    ]),
                    'js' => '',
                ];

            case 'sql_enter':
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $hintTables = [];
                if (!empty($vars['s_connected'])) {
                    foreach (get_tables_names() as $table) {
                        $colMap = [];
                        foreach (get_table_fields($table) as $col) {
                            $colMap[$col] = null;
                        }
                        $hintTables[$table] = $colMap;
                    }
                }
                $hintJson = json_encode(
                    $hintTables,
                    JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                );

                return [
                    'html' => $env->render('panels/sql_enter.html.twig', [
                        'action_url' => $actionUrl,
                        'sql_script' => (string) ($vars['sql_script'] ?? ''),
                        'buttons' => $buttonStrings,
                        'hint_tables_json' => is_string($hintJson) ? $hintJson : '{}',
                    ]),
                    'js' => function_exists('js_giveFocus') ? (string) js_giveFocus('sql_enter_form', 'sql_script') : '',
                ];

            case 'adm_server':
                $iblockprOutput = is_array($vars['iblockpr_output'] ?? null) ? $vars['iblockpr_output'] : [];
                $iblock = is_array($vars['iblock'] ?? null) ? $vars['iblock'] : [];
                $rows = [];
                if (isset($iblock['names']) && is_array($iblock['names'])) {
                    $count = count($iblock['names']);
                    for ($i = 1; $i < $count; ++$i) {
                        $rows[] = [
                            'name' => (string) ($iblock['names'][$i] ?? ''),
                            'last' => (string) ($iblock['last'][$i] ?? ''),
                            'avg' => (string) ($iblock['avg'][$i] ?? ''),
                        ];
                    }
                }
                $lockHeader = str_replace(["<br>\n", '<br>'], "\n", (string) ($vars['lock_header'] ?? ''));

                return [
                    'html' => $env->render('panels/adm_server.html.twig', [
                        'connected' => !empty($vars['s_connected']),
                        'has_output' => count($iblockprOutput) > 0,
                        'action_url' => $actionUrl,
                        'server_info' => (string) ($vars['server_info'] ?? ''),
                        'lock_header' => $lockHeader,
                        'rows' => $rows,
                    ]),
                    'js' => '',
                ];

            case 'adm_dbstat':
                $admStrings = is_array($vars['adm_strings'] ?? null) ? $vars['adm_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sCust = is_array($vars['s_cust'] ?? null) ? $vars['s_cust'] : [];
                $iframeKey = (string) ($vars['iframekey_dbstat'] ?? '');
                $connected = !empty($vars['s_connected']);

                return [
                    'html' => $env->render('panels/adm_dbstat.html.twig', [
                        'connected' => $connected,
                        'action_url' => $actionUrl,
                        'analyze_label' => (string) ($admStrings['Analyze'] ?? 'Analyze'),
                        'option_select_html' => $connected
                            ? get_indexed_selectlist('db_stat_option', self::databaseStatisticOptions(), $vars['s_dbstat_option'] ?? null)
                            : '',
                        'select_label' => (string) ($buttonStrings['Select'] ?? 'Select'),
                        'iframe_url' => url_session('./iframe_content.php?key=' . $iframeKey, false),
                        'iframe_height' => $sCust['iframeheight'] ?? 300,
                    ]),
                    'js' => '',
                ];

            case 'tb_delete':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['table'])) {
                    return [
                        'html' => $env->render('panels/tb_delete.html.twig', [
                            'confirm' => self::buildConfirmContext('table', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $connected = !empty($vars['s_connected']);

                return [
                    'html' => $env->render('panels/tb_delete.html.twig', [
                        'connected' => $connected,
                        'action_url' => $actionUrl,
                        'select_table_label' => (string) ($tbStrings['SelTbDel'] ?? 'Select table'),
                        'table_select_html' => $connected
                            ? get_table_selectlist('tb_delete_name', ['owner', 'noviews'], null, true)
                            : '',
                        'delete_label' => (string) ($buttonStrings['Delete'] ?? 'Delete'),
                    ]),
                    'js' => '',
                ];

            case 'dt_enter':
                $connected = !empty($vars['s_connected']);
                $sEnterName = (string) ($vars['s_enter_name'] ?? '');
                $dtStrings = is_array($vars['dt_strings'] ?? null) ? $vars['dt_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

                if ($connected && $sEnterName === '') {
                    return [
                        'html' => $env->render('panels/dt_enter.html.twig', [
                            'connected' => true,
                            'show_table_selector' => true,
                            'action_url' => $actionUrl,
                            'select_table_label' => (string) ($dtStrings['SelTable'] ?? 'Select table'),
                            'table_select_html' => get_table_selectlist('dt_enter_name', ['noviews', 'insert'], null, true),
                            'select_label' => (string) ($buttonStrings['Select'] ?? 'Select'),
                            'form_html' => '',
                        ]),
                        'js' => '',
                    ];
                }

                if ($connected && class_exists(\DataFormEnter::class)) {
                    $sFields = is_array($vars['s_fields'] ?? null) ? $vars['s_fields'] : [];
                    $sEnterValues = is_array($vars['s_enter_values'] ?? null) ? $vars['s_enter_values'] : [];
                    $df = new \DataFormEnter($sEnterName, $sFields[$sEnterName] ?? [], $sEnterValues);

                    return [
                        'html' => $env->render('panels/dt_enter.html.twig', [
                            'connected' => true,
                            'show_table_selector' => false,
                            'form_html' => (string) $df->renderHTML(),
                        ]),
                        'js' => function_exists('js_giveFocus') ? (string) js_giveFocus('dt_enter_form', 'dt_enter_field_0') : '',
                    ];
                }

                return ['html' => '', 'js' => ''];

            case 'dt_edit':
                $instance = $vars['instance'] ?? '';
                $sEditWhere = is_array($vars['s_edit_where'] ?? null) ? $vars['s_edit_where'] : [];
                $sFields = is_array($vars['s_fields'] ?? null) ? $vars['s_fields'] : [];
                $sEditValues = is_array($vars['s_edit_values'] ?? null) ? $vars['s_edit_values'] : [];

                if (isset($sEditWhere[$instance]) && class_exists(\DataFormEdit::class)) {
                    $table = (string) ($sEditWhere[$instance]['table'] ?? '');
                    $where = (string) ($sEditWhere[$instance]['where'] ?? '');
                    $df = new \DataFormEdit(
                        $table,
                        $sFields[$table] ?? [],
                        $sEditValues[$instance] ?? [],
                        substr($where, 6),
                        $instance
                    );

                    return [
                        'html' => $env->render('panels/dt_edit.html.twig', [
                            'form_html' => (string) $df->renderHTML(),
                        ]),
                        'js' => '',
                    ];
                }

                return ['html' => '', 'js' => ''];

            case 'sql_output':
                $sSql = is_array($vars['s_sql'] ?? null) ? $vars['s_sql'] : [];
                $sqlStrings = is_array($vars['sql_strings'] ?? null) ? $vars['sql_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $mode = 'empty';
                $isqlLines = [];
                $resultsHtml = '';
                $bufferHtml = '';

                if (!empty($vars['isql_flag']) || !empty($vars['plan_flag'])) {
                    $mode = 'isql';
                    $binOut = is_array($vars['binary_output'] ?? null) ? $vars['binary_output'] : [];
                    array_shift($binOut);
                    foreach ($binOut as $line) {
                        $escaped = str_replace(' ', '&nbsp;', (string) fb_escape_html((string) $line));
                        $isqlLines[] = nl2br($escaped);
                    }
                } elseif (isset($vars['results']) && is_array($vars['results'])) {
                    $mode = 'results';
                    $fieldinfo = is_array($vars['fieldinfo'] ?? null) ? $vars['fieldinfo'] : [];
                    $chunks = [];
                    foreach ($vars['results'] as $idx => $result) {
                        if (!is_array($result) || $result === []) {
                            continue;
                        }
                        if (function_exists('get_result_table') && function_exists('sql_export_button')) {
                            $chunks[] = (string) get_result_table($result, $fieldinfo[$idx] ?? [], $idx);
                            $chunks[] = (string) sql_export_button($idx);
                        }
                    }
                    $resultsHtml = implode('', $chunks);
                    if (isset($GLOBALS['s_sql']) && is_array($GLOBALS['s_sql'])) {
                        $GLOBALS['s_sql']['buffer'] = $resultsHtml;
                    }
                } elseif (isset($sSql['buffer']) && (string) $sSql['buffer'] !== '') {
                    $mode = 'buffer';
                    $bufferHtml = (string) $sSql['buffer'];
                }

                return [
                    'html' => $env->render('panels/sql_output.html.twig', [
                        'action_url' => $actionUrl,
                        'mode' => $mode,
                        'isql_lines' => $isqlLines,
                        'results_html' => $resultsHtml,
                        'buffer_html' => $bufferHtml,
                        'display_buffer_label' => (string) ($sqlStrings['DisplBuf'] ?? 'buffered'),
                        'has_more' => ($sSql['more'] ?? false) === true,
                        'display_all_label' => (string) ($buttonStrings['DisplAll'] ?? 'Display all'),
                    ]),
                    'js' => '',
                ];

            case 'db_systable':
                $connected = ($vars['s_connected'] ?? false) === true;
                if (!$connected) {
                    return ['html' => '', 'js' => ''];
                }

                $dbStrings = is_array($vars['db_strings'] ?? null) ? $vars['db_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sSystable = is_array($vars['s_systable'] ?? null) ? $vars['s_systable'] : [];
                $table = (string) ($sSystable['table'] ?? '');
                $ffield = (string) ($sSystable['ffield'] ?? '');
                $fvalue = (string) ($sSystable['fvalue'] ?? '');

                $serverFamily = defined('SERVER_FAMILY') ? SERVER_FAMILY : 'FB';
                $serverVersion = defined('SERVER_VERSION') ? SERVER_VERSION : 30;

                return [
                    'html' => $env->render('panels/db_systable.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $dbStrings,
                        'select_label' => (string) ($buttonStrings['Select'] ?? 'Select'),
                        'sysdata' => !empty($sSystable['sysdata']),
                        'ffield' => $ffield,
                        'fvalue' => $fvalue,
                        'systable_select_html' => get_selectlist(
                            'db_systable',
                            get_system_tables($serverFamily, $serverVersion),
                            $table,
                            true,
                            ['data-action' => 'systable-filter-fields', 'id' => 'db_systable_list']
                        ),
                        'field_select_html' => ($table !== '' && function_exists('systable_field_select'))
                            ? (string) systable_field_select($table, $ffield)
                            : '',
                        'value_select_html' => ($ffield !== '' && function_exists('systable_value_select'))
                            ? (string) systable_value_select($table, $ffield, $fvalue)
                            : '',
                        'systable_html' => (isset($vars['systable']) && function_exists('get_systable_html'))
                            ? (string) get_systable_html($vars['systable'], $sSystable)
                            : '',
                    ]),
                    'js' => '',
                ];

            case 'dt_import':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }
                $dtStrings = is_array($vars['dt_strings'] ?? null) ? $vars['dt_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sCsv = is_array($vars['s_csv'] ?? null) ? $vars['s_csv'] : [];

                return [
                    'html' => $env->render('panels/dt_import.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $dtStrings,
                        'import_label' => (string) ($buttonStrings['Import'] ?? 'Import'),
                        'table_select_html' => get_table_selectlist('dt_import_table', ['insert'], null, true),
                        'import_null' => !empty($sCsv['import_null']),
                    ]),
                    'js' => '',
                ];

            case 'dt_export':
                $connected = !empty($vars['s_connected']);
                $dtStrings = is_array($vars['dt_strings'] ?? null) ? $vars['dt_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sExport = is_array($vars['s_export'] ?? null) ? $vars['s_export'] : [];
                $sCust = is_array($vars['s_cust'] ?? null) ? $vars['s_cust'] : [];
                $iframeKey = isset($vars['iframekey_export']) ? (string) $vars['iframekey_export'] : '';

                $ctx = [
                    'connected' => $connected,
                    'action_url' => $actionUrl,
                    'labels' => $dtStrings,
                    'buttons' => $buttonStrings,
                    'iframe_url' => $iframeKey !== '' ? url_session('./iframe_content.php?key=' . $iframeKey, false) : '',
                    'iframe_height' => $sCust['iframeheight'] ?? 300,
                ];

                if ($connected) {
                    $source = is_array($sExport['source'] ?? null) ? $sExport['source'] : [];
                    $target = is_array($sExport['target'] ?? null) ? $sExport['target'] : [];
                    $general = is_array($sExport['general'] ?? null) ? $sExport['general'] : [];
                    $textarea = is_array($sCust['textarea'] ?? null) ? $sCust['textarea'] : [];

                    $ctx += [
                        'format_select_html' => get_indexed_selectlist('dt_export_format', get_export_formats(), $sExport['format'] ?? 'csv', false, ['data-action' => 'export-format']),
                        'source_select_html' => get_indexed_selectlist('dt_export_source', get_export_sources(), $source['option'] ?? 'table', false, ['data-action' => 'export-source']),
                        'source_option' => (string) ($source['option'] ?? 'table'),
                        'source_table_select_html' => get_table_selectlist('dt_export_source_table', ['select'], $source['table'] ?? '', true),
                        'source_dbtables_select_html' => get_table_selectlist('dt_export_source_dbtables[]', ['select'], $source['dbtables'] ?? [], false, ['multiple' => 'multiple'], 4),
                        'source_query' => (string) ($source['query'] ?? ''),
                        'target_select_html' => get_indexed_selectlist('dt_export_target', get_export_targets(), $target['option'] ?? 'screen', false, ['data-action' => 'export-target']),
                        'target_option' => (string) ($target['option'] ?? 'screen'),
                        'target_filename_html' => get_textfield('dt_export_target_filename', 30, 255, $target['filename'] ?? '', 'text', ['id' => 'dt_export_target_filename']),
                        'textarea_rows' => $textarea['rows'] ?? 6,
                        'textarea_cols' => $textarea['cols'] ?? 80,
                        'format_options_html' => export_format_options_table($sExport),
                        'replnull_html' => get_textfield('dt_export_replnull', 8, 255, $general['replnull'] ?? ''),
                        'date_html' => get_textfield('dt_export_date', 10, 255, $general['date'] ?? ''),
                        'time_html' => get_textfield('dt_export_time', 10, 255, $general['time'] ?? ''),
                        'ignore_blobs_html' => get_checkbox('dt_export_ignore_blobs', '1', !empty($general['ignore_blobs'])),
                    ];
                }

                return [
                    'html' => $env->render('panels/dt_export.html.twig', $ctx),
                    'js' => '',
                ];

            case 'tb_watch':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }
                $sqlStrings = is_array($vars['sql_strings'] ?? null) ? $vars['sql_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sWt = is_array($vars['s_wt'] ?? null) ? $vars['s_wt'] : [];
                $configMode = isset($vars['tb_watch_cfg_flag']);

                if (!$configMode) {
                    $wtTable = (string) ($sWt['table'] ?? '');
                    ob_start();
                    if (function_exists('display_table')) {
                        display_table($sWt);
                    }
                    $displayHtml = (string) ob_get_clean();

                    return [
                        'html' => $env->render('panels/tb_watch.html.twig', [
                            'connected' => true,
                            'config_mode' => false,
                            'action_url' => $actionUrl,
                            'labels' => $sqlStrings,
                            'buttons' => $buttonStrings,
                            'table_select_html' => get_table_selectlist('tb_watch_table', ['select'], $wtTable, true),
                            'config_url' => $wtTable !== '' ? url_session($actionUrl . '?wcfg=true', false) : '',
                            'display_table_html' => $displayHtml,
                        ]),
                        'js' => '',
                    ];
                }

                ob_start();
                if (function_exists('watchtable_column_options')) {
                    watchtable_column_options(
                        $sWt['table'] ?? '',
                        $sWt['columns'] ?? [],
                        $sWt['order'] ?? '',
                        $sWt['blob_links'] ?? [],
                        $sWt['blob_as'] ?? []
                    );
                }
                $colOptsHtml = (string) ob_get_clean();
                $ascLabel = (string) ($sqlStrings['Asc'] ?? 'Asc');
                $descLabel = (string) ($sqlStrings['Desc'] ?? 'Desc');

                return [
                    'html' => $env->render('panels/tb_watch.html.twig', [
                        'connected' => true,
                        'config_mode' => true,
                        'action_url' => $actionUrl,
                        'labels' => $sqlStrings,
                        'buttons' => $buttonStrings,
                        'column_options_html' => $colOptsHtml,
                        'wt_rows' => (int) ($sWt['rows'] ?? 20),
                        'wt_start' => (int) ($sWt['start'] ?? 1),
                        'direction_select_html' => get_selectlist(
                            'tb_watch_direction',
                            [$ascLabel, $descLabel],
                            (($sWt['direction'] ?? 'ASC') === 'ASC') ? $ascLabel : $descLabel
                        ),
                        'edit_select_html' => get_yesno_selectlist('tb_watch_edit', !empty($sWt['edit']) ? 'Yes' : 'No'),
                        'del_select_html' => get_yesno_selectlist('tb_watch_del', !empty($sWt['delete']) ? 'Yes' : 'No'),
                        'tblob_inline_select_html' => get_yesno_selectlist('tb_watch_tblob_inline', !empty($sWt['tblob_inline']) ? 'Yes' : 'No'),
                        'wt_tblob_chars' => (int) ($sWt['tblob_chars'] ?? 50),
                        'wt_condition' => (string) ($sWt['condition'] ?? ''),
                    ]),
                    'js' => '',
                ];

            case 'tb_create':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $createTable = (string) ($vars['s_create_table'] ?? '');
                $createNum = (int) ($vars['s_create_num'] ?? 0);

                if ($createNum <= 0) {
                    return [
                        'html' => $env->render('panels/tb_create.html.twig', [
                            'connected' => true,
                            'step' => 'init',
                            'action_url' => $actionUrl,
                            'labels' => $tbStrings,
                            'buttons' => $buttonStrings,
                            'table_field_html' => get_textfield('tb_create_table', 30, 31, $createTable),
                            'num_field_html' => get_textfield('tb_create_num', 4, 4, (string) ($vars['s_create_num'] ?? '')),
                        ]),
                        'js' => '',
                    ];
                }

                ob_start();
                js_checkColConstraint();
                $constraintJs = (string) ob_get_clean();

                $coldefs = [];
                $defColLabel = (string) ($tbStrings['DefColumn'] ?? 'Column');
                for ($i = 0; $i < $createNum; ++$i) {
                    $coldefs[] = (string) get_coldef_definition($i, $defColLabel . ' ' . ($i + 1), 5, true);
                }

                return [
                    'html' => $env->render('panels/tb_create.html.twig', [
                        'connected' => true,
                        'step' => 'columns',
                        'action_url' => $actionUrl,
                        'labels' => $tbStrings,
                        'buttons' => $buttonStrings,
                        'constraint_js_html' => $constraintJs,
                        'create_table' => $createTable,
                        'coldefs_html' => implode('', $coldefs),
                    ]),
                    'js' => '',
                ];

            case 'acc_udf':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['udf'])) {
                    return [
                        'html' => $env->render('panels/acc_udf.html.twig', [
                            'confirm' => self::buildConfirmContext('udf', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }
                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sUdfs = is_array($vars['s_udfs'] ?? null) ? $vars['s_udfs'] : [];

                return [
                    'html' => $env->render('panels/acc_udf.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'udf_table_html' => ($sUdfs !== [] && function_exists('get_udf_table'))
                            ? (string) get_udf_table($sUdfs, $vars['s_udfs_order'] ?? 1, $vars['s_udfs_dir'] ?? 'ASC')
                            : '',
                        'udf_select_html' => function_exists('get_udf_select') ? (string) get_udf_select('acc_udf_dname') : '',
                    ]),
                    'js' => '',
                ];

            case 'acc_gen':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['generator'])) {
                    return [
                        'html' => $env->render('panels/acc_gen.html.twig', [
                            'confirm' => self::buildConfirmContext('generator', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }
                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $rawGenerators = is_array($vars['generators'] ?? null) ? $vars['generators'] : [];
                $generators = [];
                foreach ($rawGenerators as $idx => $gen) {
                    if (!is_array($gen)) {
                        continue;
                    }
                    $generators[] = [
                        'idx' => $idx,
                        'name' => (string) ($gen['name'] ?? ''),
                        'value' => (int) ($gen['value'] ?? 0),
                    ];
                }

                return [
                    'html' => $env->render('panels/acc_gen.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'generators' => $generators,
                    ]),
                    'js' => '',
                ];
        }

        $delegated = AdminUserTablePanelRenderer::render($panelName, $vars, $env, $actionUrl)
            ?? AccessoriesPanelRenderer::render($panelName, $vars, $env, $actionUrl);
        if ($delegated !== null) {
            return $delegated;
        }

        return ['html' => '', 'js' => ''];
    }

    /**
     * Capture output from legacy echo-based helper functions.
     */
    public static function capture(callable $fn): string
    {
        ob_start();
        $fn();

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $vars
     * @return array<string, mixed>
     */
    public static function buildConfirmContext(string $subject, string $instance, array $vars): array
    {
        $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
        $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

        if ($subject === 'row') {
            $question = (string) ($sConfirmations['row'][$instance]['msg'] ?? '');
            $suffix = $instance;
        } else {
            $question = (string) ($sConfirmations[$subject]['msg'] ?? '');
            $suffix = '';
        }

        return [
            'action_url' => self::actionUrl(),
            'subject' => $subject,
            'instance' => $suffix,
            'question' => $question,
            'no_label' => (string) ($buttonStrings['No'] ?? 'No'),
            'yes_label' => (string) ($buttonStrings['Yes'] ?? 'Yes'),
        ];
    }

    private static function actionUrl(): string
    {
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/database.php');

        return function_exists('url_session') ? (string) url_session($script, false) : $script;
    }

    /**
     * @return array<int, string>
     */
    private static function databaseStatisticOptions(): array
    {
        return [
            (defined('IBASE_STS_HDR_PAGES') ? (int) IBASE_STS_HDR_PAGES : 1) => 'header page',
            (defined('IBASE_STS_DB_LOG') ? (int) IBASE_STS_DB_LOG : 2) => 'log page',
            (defined('IBASE_STS_DATA_PAGES') ? (int) IBASE_STS_DATA_PAGES : 4) => 'data pages',
            (defined('IBASE_STS_IDX_PAGES') ? (int) IBASE_STS_IDX_PAGES : 8) => 'index leaf pages',
            (defined('IBASE_STS_SYS_RELATIONS') ? (int) IBASE_STS_SYS_RELATIONS : 16) => 'system relations',
        ];
    }
}
