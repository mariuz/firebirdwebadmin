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
        'sql_enter',
        'adm_server',
        'adm_dbstat',
        'tb_delete',
        'dt_enter',
        'dt_edit',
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

                if ($connected && $sEnterName !== '' && class_exists(\DataFormEnter::class)) {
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
        }

        return ['html' => '', 'js' => ''];
    }

    /**
     * @param array<string, mixed> $vars
     * @return array<string, mixed>
     */
    private static function buildConfirmContext(string $subject, string $instance, array $vars): array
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
