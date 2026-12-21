<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use Twig\Environment;

/**
 * Twig 3 panel renderers for Tables, Users, and Admin maintenance panels.
 */
final class AdminUserTablePanelRenderer
{
    /**
     * @param array<string, mixed> $vars
     * @return array{html: string, js: string}|null
     */
    public static function render(string $panelName, array $vars, Environment $env, string $actionUrl): ?array
    {
        switch ($panelName) {
            case 'tb_dropfields':
                if (!isset($_POST['drop_cols'])) {
                    return ['html' => '', 'js' => ''];
                }
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $messages = is_array($vars['MESSAGES'] ?? null) ? $vars['MESSAGES'] : [];

                if (!isset($_POST['tb_selected_fields']) || !is_array($_POST['tb_selected_fields'])) {
                    $GLOBALS['message'] = (string) ($tbStrings['SelColDel'] ?? '');
                    return ['html' => '', 'js' => ''];
                }

                $columns = array_map(static fn (mixed $c): string => (string) $c, $_POST['tb_selected_fields']);
                return [
                    'html' => $env->render('panels/tb_dropfields.html.twig', [
                        'show_form' => true,
                        'action_url' => $actionUrl,
                        'title' => (string) ($tbStrings['DropManyColTitle'] ?? ''),
                        'table_name' => (string) $_POST['drop_cols'],
                        'columns' => $columns,
                        'confirm_message' => (string) ($messages['CONFIRM_MANY_COLUMNS_DELETE'] ?? ''),
                        'buttons' => $buttonStrings,
                    ]),
                    'js' => '',
                ];

            case 'tb_droptables':
                if (!isset($_POST['drop_tables'])) {
                    return ['html' => '', 'js' => ''];
                }
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $messages = is_array($vars['MESSAGES'] ?? null) ? $vars['MESSAGES'] : [];
                $warnings = is_array($vars['WARNINGS'] ?? null) ? $vars['WARNINGS'] : [];

                if (!isset($_POST['tb_selected_tables']) || !is_array($_POST['tb_selected_tables'])) {
                    $GLOBALS['message'] = (string) ($warnings['SELECT_TABLE_FIRST'] ?? '');
                    return ['html' => '', 'js' => ''];
                }

                $tables = array_map(static fn (mixed $t): string => (string) $t, $_POST['tb_selected_tables']);
                return [
                    'html' => $env->render('panels/tb_droptables.html.twig', [
                        'show_form' => true,
                        'action_url' => $actionUrl,
                        'title' => (string) ($tbStrings['DropManyTables'] ?? ''),
                        'drop_tables_value' => (string) $_POST['drop_tables'],
                        'tables' => $tables,
                        'sql_command_label' => (string) ($tbStrings['SQLCommand'] ?? ''),
                        'confirm_message' => (string) ($messages['CONFIRM_MANY_TABLES_DELETE'] ?? ''),
                        'buttons' => $buttonStrings,
                    ]),
                    'js' => '',
                ];

            case 'tb_show':
                $dropfields = self::render('tb_dropfields', $vars, $env, $actionUrl);
                $dropfieldsHtml = $dropfields['html'] ?? '';

                $connected = !empty($vars['s_connected']);
                $sTables = is_array($vars['s_tables'] ?? null) ? $vars['s_tables'] : [];
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

                if (!$connected) {
                    return [
                        'html' => $env->render('panels/tb_show.html.twig', [
                            'dropfields_html' => $dropfieldsHtml,
                            'connected' => false,
                        ]),
                        'js' => '',
                    ];
                }

                $showCounts = !empty($vars['s_tables_counts']);
                $items = [];
                foreach ($sTables as $tablename => $properties) {
                    if (!is_array($properties) || !empty($properties['is_view'])) {
                        continue;
                    }
                    $name = (string) $tablename;
                    $title = ($showCounts && isset($properties['count']))
                        ? $name . '&nbsp;[' . $properties['count'] . ']'
                        : $name;
                    $status = (string) ($properties['status'] ?? 'close');
                    $foldUrl = fold_detail_url('table', $status, $name, $title);
                    $commentUrl = comment_link_attrs('table', $name);
                    $html = ($status === 'open')
                        ? get_opened_table($name, $title, $foldUrl, $commentUrl, 'tc_' . $name)
                        : get_closed_detail($title, $foldUrl, $commentUrl, 'tc_' . $name);

                    $items[] = ['name' => $name, 'html' => (string) $html];
                }

                return [
                    'html' => $env->render('panels/tb_show.html.twig', [
                        'dropfields_html' => $dropfieldsHtml,
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $tbStrings,
                        'buttons' => $buttonStrings,
                        'table_items' => $items,
                        'table_count' => count($items),
                        'counts_cb_html' => get_checkbox('tb_show_counts', '1', $showCounts),
                        'cnames_cb_html' => get_checkbox('tb_show_cnames', '1', !empty($vars['s_tables_cnames'])),
                        'def_cb_html' => get_checkbox('tb_show_def', '1', !empty($vars['s_tables_def'])),
                        'comp_cb_html' => get_checkbox('tb_show_comp', '1', !empty($vars['s_tables_comp'])),
                        'comments_cb_html' => get_checkbox('tb_show_comments', '1', !empty($vars['s_tables_comment'])),
                    ]),
                    'js' => '',
                ];

            case 'tb_showselectable':
                if (empty($vars['s_connected']) || !is_array($vars['s_tables'] ?? null)) {
                    return ['html' => '', 'js' => ''];
                }

                $droptables = self::render('tb_droptables', $vars, $env, $actionUrl);
                $droptablesHtml = $droptables['html'] ?? '';

                $ptitleStrings = is_array($vars['ptitle_strings'] ?? null) ? $vars['ptitle_strings'] : [];
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $currentMessage = (string) ($GLOBALS['message'] ?? ($vars['message'] ?? ''));

                $rows = [];
                foreach ($vars['s_tables'] as $tablename => $properties) {
                    if (!is_array($properties) || !empty($properties['is_view'])) {
                        continue;
                    }
                    $name = (string) $tablename;
                    $rows[] = [
                        'name' => $name,
                        'checkbox_html' => get_checkbox('tb_selected_tables[]', $name, ''),
                    ];
                }

                return [
                    'html' => $env->render('panels/tb_showselectable.html.twig', [
                        'connected' => true,
                        'close_url' => url_session($actionUrl . '?default', false),
                        'close_label' => (string) ($ptitleStrings['Close'] ?? 'Close'),
                        'selector_title' => (string) ($ptitleStrings['tb_selector'] ?? 'Select Tables'),
                        'droptables_html' => $droptablesHtml,
                        'show_selector_form' => $currentMessage === '',
                        'drop_tables_posted' => isset($_POST['drop_tables']),
                        'labels' => $tbStrings,
                        'buttons' => $buttonStrings,
                        'table_rows' => $rows,
                    ]),
                    'js' => '',
                ];

            case 'tb_modify':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['column'])) {
                    return [
                        'html' => $env->render('panels/tb_modify.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('column', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $connected = !empty($vars['s_connected']);
                $modifyName = (string) ($vars['s_modify_name'] ?? '');
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

                if ($connected && $modifyName === '') {
                    return [
                        'html' => $env->render('panels/tb_modify.html.twig', [
                            'mode' => 'select_table',
                            'action_url' => $actionUrl,
                            'labels' => $tbStrings,
                            'buttons' => $buttonStrings,
                            'table_select_html' => get_table_selectlist('tb_modify_name', ['owner', 'noviews'], null, true),
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['col_add_flag'])) {
                    $constraintJs = PanelRenderer::capture(static function (): void {
                        js_checkColConstraint();
                    });
                    return [
                        'html' => $env->render('panels/tb_modify.html.twig', [
                            'mode' => 'add_col',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'constraint_js_html' => $constraintJs,
                            'coldef_html' => get_coldef_definition('add', (string) ($tbStrings['DefNewCol'] ?? 'New Column'), 5, true),
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['col_mod_flag'])) {
                    $sColdefs = is_array($vars['s_coldefs'] ?? null) ? $vars['s_coldefs'] : [];
                    $modCol = (string) ($vars['s_modify_col'] ?? '');
                    return [
                        'html' => $env->render('panels/tb_modify.html.twig', [
                            'mode' => 'mod_col',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'datatype_html' => get_datatype_definition('mod', 'Change the Definitions for Column ' . $modCol, 2),
                            'constraint_html' => get_column_constraint_definition($sColdefs['mod'] ?? [], 'mod'),
                        ]),
                        'js' => '',
                    ];
                }

                if ($connected) {
                    $colOptions = PanelRenderer::capture(static function () use ($modifyName): void {
                        build_column_options($modifyName);
                    });
                    return [
                        'html' => $env->render('panels/tb_modify.html.twig', [
                            'mode' => 'actions',
                            'action_url' => $actionUrl,
                            'labels' => $tbStrings,
                            'buttons' => $buttonStrings,
                            'column_options_html' => $colOptions,
                        ]),
                        'js' => '',
                    ];
                }

                return ['html' => '', 'js' => ''];

            case 'usr_user':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['user'])) {
                    return [
                        'html' => $env->render('panels/usr_user.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('user', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $usrStrings = is_array($vars['usr_strings'] ?? null) ? $vars['usr_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $udata = is_array($vars['udata'] ?? null) ? $vars['udata'] : [];

                if (isset($vars['user_add_flag'])) {
                    return [
                        'html' => $env->render('panels/usr_user.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'user_def_html' => function_exists('user_definition')
                                ? (string) user_definition($udata, (string) ($usrStrings['CreateUsr'] ?? 'Create User'))
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                $sUserName = (string) ($vars['s_user_name'] ?? '');
                if ($sUserName !== '') {
                    return [
                        'html' => $env->render('panels/usr_user.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'user_def_html' => function_exists('user_definition')
                                ? (string) user_definition($udata, sprintf((string) ($usrStrings['ModUser'] ?? 'Modify %s'), $sUserName), true)
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $rawUsers = is_array($vars['users'] ?? null) ? $vars['users'] : [];
                $usersList = [];
                foreach ($rawUsers as $uname => $info) {
                    if (!is_array($info)) {
                        continue;
                    }
                    $usersList[] = [
                        'uname' => (string) $uname,
                        'fname' => (string) ($info['FIRST_NAME'] ?? ''),
                        'mname' => (string) ($info['MIDDLE_NAME'] ?? ''),
                        'lname' => (string) ($info['LAST_NAME'] ?? ''),
                    ];
                }

                $sLogin = is_array($vars['s_login'] ?? null) ? $vars['s_login'] : [];
                $sysdbaPwHtml = '';
                if (($sLogin['user'] ?? '') !== 'SYSDBA') {
                    $sysdbaPwHtml = PanelRenderer::capture(static function () use ($usrStrings, $vars): void {
                        sysdba_pw_textfield(
                            (string) ($usrStrings['SysdbaPW'] ?? 'SYSDBA Password'),
                            (string) ($usrStrings['Required'] ?? ''),
                            (string) ($vars['s_sysdba_pw'] ?? '')
                        );
                    });
                }

                $userOptsAll = PanelRenderer::capture(static function (): void {
                    build_user_options(true);
                });
                $userOptsNoSysdba = PanelRenderer::capture(static function (): void {
                    build_user_options(false);
                });

                return [
                    'html' => $env->render('panels/usr_user.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $usrStrings,
                        'buttons' => $buttonStrings,
                        'users' => $usersList,
                        'sysdba_pw_html' => $sysdbaPwHtml,
                        'user_options_all_html' => $userOptsAll,
                        'user_options_no_sysdba_html' => $userOptsNoSysdba,
                    ]),
                    'js' => '',
                ];

            case 'usr_role':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['role'])) {
                    return [
                        'html' => $env->render('panels/usr_role.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('role', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $usrStrings = is_array($vars['usr_strings'] ?? null) ? $vars['usr_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $rawRoles = is_array($vars['roles'] ?? null) ? $vars['roles'] : [];
                $rawUsers = is_array($vars['users'] ?? null) ? $vars['users'] : [];

                $rolesList = [];
                foreach ($rawRoles as $rname => $rdata) {
                    if (!is_array($rdata)) {
                        continue;
                    }
                    $members = is_array($rdata['members'] ?? null)
                        ? array_map(static fn (mixed $m): string => (string) $m, $rdata['members'])
                        : [];
                    $rolesList[] = [
                        'name' => (string) $rname,
                        'owner' => (string) ($rdata['owner'] ?? ''),
                        'members' => $members,
                    ];
                }

                $selAddRole = isset($_POST['usr_role_addname']) ? (string) $_POST['usr_role_addname'] : '';
                $selRemRole = isset($_POST['usr_role_removename']) ? (string) $_POST['usr_role_removename'] : '';

                $addRoleOpts = PanelRenderer::capture(static function () use ($rawRoles, $selAddRole): void {
                    if (function_exists('build_roles_options')) {
                        build_roles_options($rawRoles, $selAddRole);
                    }
                });
                $remRoleOpts = PanelRenderer::capture(static function () use ($rawRoles, $selRemRole): void {
                    if (function_exists('build_roles_options')) {
                        build_roles_options($rawRoles, $selRemRole);
                    }
                });

                $preAddUser = isset($_POST['usr_role_adduser']) ? (string) $_POST['usr_role_adduser'] : null;
                $preRemUser = !empty($_POST['usr_role_removeuser']) ? (string) $_POST['usr_role_removeuser'] : null;

                if ($rawUsers !== []) {
                    $userOptions = array_keys($rawUsers);
                    $userOptions[] = 'PUBLIC';
                    $addUserField = get_selectlist('usr_role_adduser', $userOptions, $preAddUser, true);
                    $remUserField = get_selectlist('usr_role_removeuser', $userOptions, $preRemUser, true);
                } else {
                    $addUserField = get_textfield('usr_role_adduser', 20, 80, $preAddUser);
                    $remUserField = get_textfield('usr_role_removeuser', 20, 80, $preRemUser);
                }

                return [
                    'html' => $env->render('panels/usr_role.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $usrStrings,
                        'buttons' => $buttonStrings,
                        'roles' => $rolesList,
                        'add_role_options_html' => $addRoleOpts,
                        'remove_role_options_html' => $remRoleOpts,
                        'add_user_field_html' => $addUserField,
                        'remove_user_field_html' => $remUserField,
                    ]),
                    'js' => '',
                ];

            case 'adm_backup':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $admStrings = is_array($vars['adm_strings'] ?? null) ? $vars['adm_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sLogin = is_array($vars['s_login'] ?? null) ? $vars['s_login'] : [];
                $sBackup = is_array($vars['s_backup'] ?? null) ? $vars['s_backup'] : [];
                $sCust = is_array($vars['s_cust'] ?? null) ? $vars['s_cust'] : [];
                $iframeKey = isset($vars['iframekey_backup']) ? (string) $vars['iframekey_backup'] : '';

                $sysdbaPwHtml = '';
                if (($sLogin['user'] ?? '') !== 'SYSDBA') {
                    $sysdbaPwHtml = PanelRenderer::capture(static function () use ($admStrings, $vars): void {
                        sysdba_pw_textfield(
                            (string) ($admStrings['SysdbaPW'] ?? 'SYSDBA Password'),
                            (string) ($admStrings['Required'] ?? ''),
                            (string) ($vars['s_sysdba_pw'] ?? '')
                        );
                    });
                }

                return [
                    'html' => $env->render('panels/adm_backup.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $admStrings,
                        'buttons' => $buttonStrings,
                        'sysdba_pw_html' => $sysdbaPwHtml,
                        'backup_dir' => (defined('BACKUP_DIR') && BACKUP_DIR !== '') ? (string) BACKUP_DIR : '',
                        'target_field_html' => get_textfield('adm_bu_target', 50, 256, $sBackup['target'] ?? ''),
                        'backup' => [
                            'mdonly' => !empty($sBackup['mdonly']),
                            'nogc' => !empty($sBackup['nogc']),
                            'mdoldstyle' => !empty($sBackup['mdoldstyle']),
                            'ignorecs' => !empty($sBackup['ignorecs']),
                            'transport' => !empty($sBackup['transport']),
                            'ignorelt' => !empty($sBackup['ignorelt']),
                            'convert' => !empty($sBackup['convert']),
                            'verbose' => !empty($sBackup['verbose']),
                        ],
                        'iframe_url' => $iframeKey !== '' ? url_session('./iframe_content.php?key=' . $iframeKey, false) : '',
                        'iframe_height' => $sCust['iframeheight'] ?? 300,
                    ]),
                    'js' => '',
                ];

            case 'adm_restore':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $admStrings = is_array($vars['adm_strings'] ?? null) ? $vars['adm_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sRestore = is_array($vars['s_restore'] ?? null) ? $vars['s_restore'] : [];
                $sCust = is_array($vars['s_cust'] ?? null) ? $vars['s_cust'] : [];
                $iframeKey = isset($vars['iframekey_restore']) ? (string) $vars['iframekey_restore'] : '';

                $overwriteVal = $sRestore['overwrite'] ?? false;
                $overwrite = ($overwriteVal === true || $overwriteVal === '1' || $overwriteVal === 1 || $overwriteVal === 'yes');
                $connectVal = $sRestore['connect'] ?? false;
                $connectAfter = ($connectVal === true || $connectVal === '1' || $connectVal === 1 || $connectVal === 'yes');

                return [
                    'html' => $env->render('panels/adm_restore.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $admStrings,
                        'buttons' => $buttonStrings,
                        'backup_dir' => (defined('BACKUP_DIR') && BACKUP_DIR !== '') ? (string) BACKUP_DIR : '',
                        'source_field_html' => get_textfield('adm_re_source', 50, 256, $sRestore['source'] ?? ''),
                        'target_field_html' => get_textfield('adm_re_target', 50, 256, $sRestore['target'] ?? ''),
                        'restore' => [
                            'overwrite' => $overwrite,
                            'inactive' => !empty($sRestore['inactive']),
                            'novalidity' => !empty($sRestore['novalidity']),
                            'oneattime' => !empty($sRestore['oneattime']),
                            'kill' => !empty($sRestore['kill']),
                            'useall' => !empty($sRestore['useall']),
                            'verbose' => !empty($sRestore['verbose']),
                            'connect' => $connectAfter,
                        ],
                        'iframe_url' => $iframeKey !== '' ? url_session('./iframe_content.php?key=' . $iframeKey, false) : '',
                        'iframe_height' => $sCust['iframeheight'] ?? 300,
                    ]),
                    'js' => '',
                ];

            case 'adm_gfix':
                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $admStrings = is_array($vars['adm_strings'] ?? null) ? $vars['adm_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sLogin = is_array($vars['s_login'] ?? null) ? $vars['s_login'] : [];
                $sGfix = is_array($vars['s_gfix'] ?? null) ? $vars['s_gfix'] : [];

                $sysdbaPwHtml = '';
                if (($sLogin['user'] ?? '') !== 'SYSDBA') {
                    $sysdbaPwHtml = PanelRenderer::capture(static function () use ($admStrings, $vars): void {
                        sysdba_pw_textfield(
                            (string) ($admStrings['SysdbaPW'] ?? 'SYSDBA Password'),
                            (string) ($admStrings['Required'] ?? ''),
                            (string) ($vars['s_sysdba_pw'] ?? '')
                        );
                    });
                }

                return [
                    'html' => $env->render('panels/adm_gfix.html.twig', [
                        'connected' => true,
                        'action_url' => $actionUrl,
                        'labels' => $admStrings,
                        'buttons' => $buttonStrings,
                        'sysdba_pw_html' => $sysdbaPwHtml,
                        'buffers_field_html' => get_textfield('adm_buffers', 6, 5, $sGfix['buffers'] ?? 75),
                        'dialect_select_html' => get_selectlist('adm_sql_dialect', [1, 3], $sGfix['dialect'] ?? '', true),
                        'access_mode_select_html' => get_selectlist('adm_access_mode', [$admStrings['ReadWrite'] ?? 'Read/Write', $admStrings['ReadOnly'] ?? 'Read-Only'], $sGfix['access_mode'] ?? '', true),
                        'write_mode_select_html' => get_selectlist('adm_write_mode', [$admStrings['Sync'] ?? 'Sync', $admStrings['Async'] ?? 'Async'], $sGfix['write_mode'] ?? '', true),
                        'use_space_select_html' => get_selectlist('adm_use_space', [$admStrings['SmallFull'] ?? 'Full', $admStrings['Reserve'] ?? 'Reserve'], $sGfix['use_space'] ?? '', true),
                        'shut_secs_field_html' => get_textfield('adm_shut_secs', 5, 4, $sGfix['shutdown_seconds'] ?? 3),
                        'gfix' => [
                            'sweep_interval' => (int) ($sGfix['sweep_interval'] ?? 20000),
                            'sweep_ignore' => !empty($sGfix['sweep_ignore']),
                            'repair' => (string) ($sGfix['repair'] ?? ''),
                            'repair_ignore' => !empty($sGfix['repair_ignore']),
                            'shutdown' => (string) ($sGfix['shutdown'] ?? ''),
                            'reconnect' => !empty($sGfix['reconnect']),
                        ],
                    ]),
                    'js' => '',
                ];
        }

        return null;
    }
}
