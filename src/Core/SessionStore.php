<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

/**
 * Typed session state store replacing the legacy procedural defaults and
 * globalize/localize arrays in inc/session.inc.php.
 */
final class SessionStore
{
    /**
     * All session variable keys persisted between requests.
     *
     * @var list<string>
     */
    public const SESSION_KEYS = [
        's_init',
        's_cookies',
        's_stylesheet_etag',
        's_connected',
        's_binpath',
        's_useragent',
        's_referer',
        's_page',
        's_cust',
        's_login',
        's_create_db',
        's_create_user',
        's_create_pw',
        's_create_host',
        's_create_pagesize',
        's_create_charset',
        's_delete_db',
        's_systable',
        's_system_table',
        's_system_data',
        's_systbl_order',
        's_systbl_dir',
        's_tables',
        's_fields',
        's_foreigns',
        's_primaries',
        's_uniques',
        's_tables_valid',
        's_tables_counts',
        's_tables_cnames',
        's_tables_def',
        's_tables_comp',
        's_tables_comment',
        's_charsets',
        's_create_table',
        's_create_num',
        's_coldefs',
        's_modify_name',
        's_modify_col',
        's_enter_name',
        's_enter_values',
        's_mod_domain',
        's_domains',
        's_domains_valid',
        's_triggers',
        's_triggers_valid',
        's_triggerdefs',
        's_viewdefs',
        's_views_counts',
        's_procedures',
        's_proceduredefs',
        's_procedures_valid',
        's_indexes',
        's_mod_index',
        's_index_order',
        's_index_dir',
        's_udfs',
        's_udfs_valid',
        's_udfs_order',
        's_udfs_dir',
        's_exceptions',
        's_exceptions_valid',
        's_exceptions_order',
        's_exceptions_dir',
        's_exception_defs',
        's_wt',
        's_watch_buffer',
        's_sql',
        's_edit_idx',
        's_edit_where',
        's_edit_values',
        's_delete_idx',
        's_confirmations',
        's_sysdba_pw',
        's_user_name',
        's_sql_buffer',
        's_sql_pointer',
        's_gfix',
        's_dbstat_option',
        's_backup',
        's_restore',
        's_csv',
        's_export',
        's_iframejobs',
        's_POST',
        's_GET',
        's_database_panels',
        's_tables_panels',
        's_accessories_panels',
        's_sql_panels',
        's_data_panels',
        's_users_panels',
        's_admin_panels',
    ];

    /**
     * Configuration, language, and per-request globals bridged by reference into
     * Slim-dispatched page scripts so legacy inc/*.inc.php functions stay in sync.
     *
     * @var list<string>
     */
    public const REQUEST_GLOBALS = [
        'ALLOWED_DIRS',
        'ALLOWED_FILES',
        'ALLOWED_HOSTS',
        'HIDE_PANELS',
        'DISABLE_SQL',
        'BACKUP_DIR',
        'ERRORS',
        'WARNINGS',
        'MESSAGES',
        'charset',
        'acc_strings',
        'adm_strings',
        'button_strings',
        'db_strings',
        'dt_strings',
        'info_strings',
        'menu_strings',
        'ptitle_strings',
        'sql_strings',
        'tb_strings',
        'usr_strings',
        'blob_types',
        'fk_actions',
        'pagesizes',
        'server_types',
        'dbhandle',
        'error',
        'fb_error',
        'php_error',
        'warning',
        'message',
        'debug',
        'externcmd',
        'binary_error',
        'binary_output',
        'js_stack',
        'sql',
        'panels',
        'no_session_referer',
        'start_time',
        'users',
        'roles',
        'generators',
        'indices',
        'db',
        'dbh',
        'isql',
        'lsql',
        'login',
        's_confirm_message',
        's_confirm_return',
        's_modify_table',
    ];

    /**
     * Build the initial session payload for a fresh session.
     *
     * @param array<string, string> $ptitleStrings
     * @param array<string, string> $admStrings
     * @param list<string> $hidePanels
     * @return array<string, mixed>
     */
    public static function defaults(array $ptitleStrings, array $admStrings, array $hidePanels = []): array
    {
        $defaultPath = defined('DEFAULT_PATH') ? (string) DEFAULT_PATH : '';
        $defaultDb = defined('DEFAULT_DB') ? (string) DEFAULT_DB : '';
        $defaultUser = defined('DEFAULT_USER') ? (string) DEFAULT_USER : 'SYSDBA';
        $defaultHost = defined('DEFAULT_HOST') ? (string) DEFAULT_HOST : 'localhost';
        $defaultRole = defined('DEFAULT_ROLE') ? (string) DEFAULT_ROLE : '';
        $defaultCache = defined('DEFAULT_CACHE') ? DEFAULT_CACHE : 75;
        $defaultCharset = defined('DEFAULT_CHARSET') ? (string) DEFAULT_CHARSET : 'UTF8';
        $defaultDialect = defined('DEFAULT_DIALECT') ? DEFAULT_DIALECT : 3;
        $defaultServer = defined('DEFAULT_SERVER') ? (string) DEFAULT_SERVER : 'FB_2.5';
        $defaultRows = defined('DEFAULT_ROWS') ? DEFAULT_ROWS : 20;
        $defaultDbstat = defined('IBASE_STS_HDR_PAGES') ? IBASE_STS_HDR_PAGES : 1;

        $defaults = [
            's_init' => true,
            's_cookies' => 'untested',
            's_stylesheet_etag' => '',
            's_connected' => false,
            's_binpath' => false,
            's_referer' => '',
            's_page' => '',
            's_cust' => function_exists('get_customize_defaults') ? get_customize_defaults(null) : [],
            's_login' => [
                'database' => $defaultPath . $defaultDb,
                'user' => $defaultUser,
                'host' => $defaultHost,
                'password' => '',
                'role' => $defaultRole,
                'cache' => $defaultCache,
                'charset' => $defaultCharset,
                'dialect' => $defaultDialect,
                'server' => $defaultServer,
            ],
            's_create_db' => '',
            's_create_user' => '',
            's_create_pw' => '',
            's_create_host' => '',
            's_create_pagesize' => 4096,
            's_create_charset' => 'NONE',
            's_delete_db' => [
                'database' => '',
                'user' => '',
                'host' => '',
                'password' => '',
            ],
            's_systable' => [
                'table' => '',
                'order' => '',
                'dir' => 'ASC',
                'ffield' => '',
                'fvalue' => '',
                'sysdata' => true,
                'refresh' => 15,
            ],
            's_system_table' => '',
            's_system_data' => true,
            's_systbl_order' => '',
            's_systbl_dir' => 'ASC',
            's_tables' => [],
            's_fields' => [],
            's_foreigns' => [],
            's_primaries' => [],
            's_uniques' => [],
            's_tables_valid' => false,
            's_tables_counts' => false,
            's_tables_cnames' => false,
            's_tables_def' => false,
            's_tables_comp' => false,
            's_tables_comment' => false,
            's_charsets' => [],
            's_create_table' => '',
            's_create_num' => '',
            's_coldefs' => [],
            's_modify_name' => '',
            's_modify_col' => '',
            's_enter_name' => '',
            's_enter_values' => [],
            's_domains' => [],
            's_domains_valid' => false,
            's_mod_domain' => '',
            's_triggers' => [],
            's_triggers_valid' => false,
            's_triggerdefs' => [],
            's_viewdefs' => [
                'name' => '',
                'source' => '',
                'check' => 'no',
            ],
            's_views_counts' => false,
            's_procedures' => [],
            's_proceduredefs' => [],
            's_procedures_valid' => false,
            's_udfs' => [],
            's_udfs_valid' => false,
            's_udfs_order' => 1,
            's_udfs_dir' => 'ASC',
            's_exceptions' => [],
            's_exceptions_valid' => false,
            's_exceptions_order' => 1,
            's_exceptions_dir' => 'ASC',
            's_exception_defs' => [],
            's_indexes' => [],
            's_mod_index' => '',
            's_index_order' => 'name',
            's_index_dir' => 'ASC',
            's_wt' => [
                'table' => '',
                'columns' => [],
                'blob_links' => [],
                'blob_as' => [],
                'rows' => $defaultRows,
                'start' => 1,
                'order' => '',
                'direction' => 'ASC',
                'edit' => true,
                'delete' => true,
                'tblob_inline' => true,
                'tblob_chars' => 50,
                'condition' => '',
                'fks' => [],
            ],
            's_watch_buffer' => '',
            's_sql' => [
                'queries' => [],
                'buffer' => '',
                'more' => false,
            ],
            's_edit_idx' => 0,
            's_edit_where' => [],
            's_edit_values' => [],
            's_delete_idx' => 0,
            's_confirmations' => [],
            's_sysdba_pw' => '',
            's_user_name' => '',
            's_sql_buffer' => [],
            's_sql_pointer' => 0,
            's_gfix' => [
                'buffers' => 75,
                'dialect' => '',
                'access_mode' => '',
                'write_mode' => '',
                'use_space' => '',
                'sweep_interval' => 20000,
                'sweep_ignore' => false,
                'repair' => '',
                'repair_ignore' => false,
                'shutdown' => '',
                'shutdown_seconds' => 3,
                'reconnect' => true,
            ],
            's_dbstat_option' => $defaultDbstat,
            's_backup' => [
                'target' => '',
                'servicemgr' => '',
                'bfactor' => 0,
                'mdonly' => '',
                'mdoldstyle' => '',
                'create' => '',
                'transport' => '',
                'convert' => '',
                'nogc' => '',
                'ignorecs' => '',
                'ignorelt' => '',
                'verbose' => true,
            ],
            's_restore' => [
                'source' => '',
                'servicemgr' => '',
                'target' => '',
                'overwrite' => 'no',
                'pagesize' => '8192',
                'buffers' => '',
                'amode' => $admStrings['ReadWrite'] ?? 'Read/Write',
                'inactive' => '',
                'oneattime' => '',
                'useall' => '',
                'novalidity' => '',
                'kill' => '',
                'verbose' => true,
                'connect' => 'no',
            ],
            's_csv' => ['import_null' => false],
            's_export' => [],
            's_iframejobs' => [],
            's_POST' => [],
            's_GET' => [],
            's_database_panels' => [
                ['db_login', $ptitleStrings['db_login'] ?? 'Database Login', 'open'],
                ['db_create', $ptitleStrings['db_create'] ?? 'Create Database', 'close'],
                ['db_delete', $ptitleStrings['db_delete'] ?? 'Delete Database', 'close'],
                ['db_systable', $ptitleStrings['db_systable'] ?? 'System Tables', 'close'],
                ['db_meta', $ptitleStrings['db_meta'] ?? 'Metadata', 'close'],
            ],
            's_tables_panels' => [
                ['tb_show', $ptitleStrings['tb_show'] ?? 'Show Tables', 'open'],
                ['tb_create', $ptitleStrings['tb_create'] ?? 'Create Table', 'close'],
                ['tb_modify', $ptitleStrings['tb_modify'] ?? 'Modify Table', 'close'],
                ['tb_delete', $ptitleStrings['tb_delete'] ?? 'Delete Table', 'close'],
            ],
            's_accessories_panels' => [
                ['acc_index', $ptitleStrings['acc_index'] ?? 'Indexes', 'close'],
                ['acc_gen', $ptitleStrings['acc_gen'] ?? 'Generators', 'close'],
                ['acc_trigger', $ptitleStrings['acc_trigger'] ?? 'Triggers', 'close'],
                ['acc_proc', $ptitleStrings['acc_proc'] ?? 'Stored Procedures', 'close'],
                ['acc_domain', $ptitleStrings['acc_domain'] ?? 'Domains', 'close'],
                ['acc_view', $ptitleStrings['acc_view'] ?? 'Views', 'close'],
                ['acc_exc', $ptitleStrings['acc_exc'] ?? 'Exceptions', 'close'],
                ['acc_udf', $ptitleStrings['acc_udf'] ?? 'UDFs', 'close'],
            ],
            's_sql_panels' => [
                ['sql_enter', $ptitleStrings['sql_enter'] ?? 'Enter Command or Script', 'open'],
                ['sql_output', $ptitleStrings['sql_output'] ?? 'Show Output', 'close'],
                ['tb_watch', $ptitleStrings['tb_watch'] ?? 'Watch Table', 'close'],
            ],
            's_data_panels' => [
                ['dt_enter', $ptitleStrings['dt_enter'] ?? 'Enter Data', 'open'],
                ['tb_watch', $ptitleStrings['tb_watch'] ?? 'Watch Table', 'close'],
                ['dt_export', $ptitleStrings['dt_export'] ?? 'Export Data', 'close'],
                ['dt_import', $ptitleStrings['dt_import'] ?? 'CSV Import', 'close'],
            ],
            's_users_panels' => [
                ['usr_user', $ptitleStrings['usr_user'] ?? 'Users', 'open'],
                ['usr_role', $ptitleStrings['usr_role'] ?? 'Roles', 'close'],
            ],
            's_admin_panels' => [
                ['adm_server', $ptitleStrings['adm_server'] ?? 'Server Statistics', 'open'],
                ['adm_dbstat', $ptitleStrings['adm_dbstat'] ?? 'Database Statistics', 'close'],
                ['adm_gfix', $ptitleStrings['adm_gfix'] ?? 'Database Maintenance', 'close'],
                ['adm_backup', $ptitleStrings['adm_backup'] ?? 'Database Backup', 'close'],
                ['adm_restore', $ptitleStrings['adm_restore'] ?? 'Database Restore', 'close'],
            ],
        ];

        foreach (['database', 'tables', 'accessories', 'sql', 'data', 'users', 'admin'] as $topic) {
            $key = 's_' . $topic . '_panels';
            foreach ($defaults[$key] as $pidx => $parray) {
                if (in_array($parray[0], $hidePanels, true)) {
                    unset($defaults[$key][$pidx]);
                }
            }
        }

        return $defaults;
    }

    /**
     * Initialize a fresh session in $_SESSION and hydrate globals.
     *
     * @param array<string, string> $ptitleStrings
     * @param array<string, string> $admStrings
     * @param list<string> $hidePanels
     */
    public static function initialize(
        array $ptitleStrings,
        array $admStrings,
        array $hidePanels = [],
        ?string $customizeCookieValue = null
    ): void {
        $vars = self::defaults($ptitleStrings, $admStrings, $hidePanels);

        if ($customizeCookieValue !== null && function_exists('set_customize_settings')) {
            $vars['s_cust'] = set_customize_settings($customizeCookieValue);
        }

        foreach ($vars as $key => $val) {
            $_SESSION[$key] = $val;
        }

        self::hydrateGlobals();
    }

    /**
     * Sync $_SESSION values into $GLOBALS for legacy compatibility.
     */
    public static function hydrateGlobals(): void
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            return;
        }

        foreach ($_SESSION as $sname => $svar) {
            $GLOBALS[$sname] = $svar;
        }
    }

    /**
     * Persist tracked $GLOBALS session keys back into $_SESSION.
     */
    public static function persistGlobals(): void
    {
        foreach (self::SESSION_KEYS as $sname) {
            if (isset($GLOBALS[$sname])) {
                $_SESSION[$sname] = $GLOBALS[$sname];
            } else {
                unset($_SESSION[$sname]);
            }
        }
    }

    /**
     * Reset all database-dependent session variables on connect/disconnect.
     */
    public static function cleanupConnectionState(): void
    {
        $defaultRows = defined('DEFAULT_ROWS') ? DEFAULT_ROWS : 20;

        $GLOBALS['s_modify_table'] = '';
        $GLOBALS['s_enter_name'] = '';
        $GLOBALS['s_tables'] = [];
        $GLOBALS['s_fields'] = [];
        $GLOBALS['s_foreigns'] = [];
        $GLOBALS['s_primaries'] = [];
        $GLOBALS['s_uniques'] = [];
        $GLOBALS['s_tables_valid'] = false;
        $GLOBALS['s_create_table'] = '';
        $GLOBALS['s_create_num'] = '';
        $GLOBALS['s_coldefs'] = [];
        $GLOBALS['s_modify_name'] = '';
        $GLOBALS['s_modify_col'] = '';
        $GLOBALS['s_enter_values'] = [];
        $GLOBALS['s_mod_domain'] = '';
        $GLOBALS['s_domains'] = [];
        $GLOBALS['s_domains_valid'] = false;
        $GLOBALS['s_triggers'] = [];
        $GLOBALS['s_triggers_valid'] = false;
        $GLOBALS['s_triggerdefs'] = [];
        $GLOBALS['s_indexes'] = [];
        $GLOBALS['s_udfs'] = [];
        $GLOBALS['s_udfs_valid'] = false;
        $GLOBALS['s_exceptions'] = [];
        $GLOBALS['s_exceptions_valid'] = false;
        $GLOBALS['s_exception_defs'] = [];
        $GLOBALS['s_mod_index'] = '';
        $GLOBALS['s_wt'] = [
            'table' => '',
            'columns' => [],
            'blob_links' => [],
            'blob_as' => [],
            'rows' => $defaultRows,
            'start' => 1,
            'order' => '',
            'direction' => 'ASC',
            'edit' => true,
            'delete' => true,
            'tblob_inline' => true,
            'tblob_chars' => 50,
            'condition' => '',
            'fks' => [],
        ];
        $GLOBALS['s_watch_buffer'] = '';
        $GLOBALS['s_sql'] = [
            'queries' => [],
            'buffer' => '',
            'more' => false,
        ];
        $GLOBALS['s_edit_idx'] = 0;
        $GLOBALS['s_edit_where'] = [];
        $GLOBALS['s_edit_values'] = [];
        $GLOBALS['s_confirm_message'] = '';
        $GLOBALS['s_confirm_return'] = '';
        $GLOBALS['s_sysdba_pw'] = '';
        $GLOBALS['s_user_name'] = '';
        $GLOBALS['s_procedures'] = [];
        $GLOBALS['s_proceduredefs'] = [];
        $GLOBALS['s_procedures_valid'] = false;
        $GLOBALS['s_viewdefs'] = [
            'name' => '',
            'source' => '',
            'check' => 'no',
        ];
        $GLOBALS['s_iframejobs'] = [];

        $db = $GLOBALS['s_login']['database'] ?? '';
        if ($db !== '' && isset($GLOBALS['s_cust']['wt'][$db]) && is_array($GLOBALS['s_cust']['wt'][$db])) {
            $wt = $GLOBALS['s_cust']['wt'][$db];
            $GLOBALS['s_wt']['table'] = $wt['table'] ?? '';
            $GLOBALS['s_wt']['start'] = $wt['start'] ?? 1;
            $GLOBALS['s_wt']['order'] = $wt['order'] ?? '';
            $GLOBALS['s_wt']['direction'] = $wt['dir'] ?? 'ASC';
            $GLOBALS['s_wt']['columns'] = false;
        }
    }

    /**
     * All global variable names bridged into Slim-dispatched page scripts.
     *
     * @return list<string>
     */
    public static function bridgeKeys(): array
    {
        return array_values(array_unique(array_merge(self::SESSION_KEYS, self::REQUEST_GLOBALS)));
    }
}
