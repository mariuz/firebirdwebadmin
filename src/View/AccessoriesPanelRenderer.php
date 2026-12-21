<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use Twig\Environment;

/**
 * Twig 3 panel renderers for Accessories panels (indexes, domains, exceptions,
 * triggers, stored procedures, views).
 */
final class AccessoriesPanelRenderer
{
    /**
     * @param array<string, mixed> $vars
     * @return array{html: string, js: string}|null
     */
    public static function render(string $panelName, array $vars, Environment $env, string $actionUrl): ?array
    {
        switch ($panelName) {
            case 'acc_index':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['index'])) {
                    return [
                        'html' => $env->render('panels/acc_index.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('index', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

                if (isset($vars['index_add_flag'])) {
                    $indexDef = PanelRenderer::capture(static function () use ($accStrings): void {
                        if (function_exists('index_definition')) {
                            index_definition(null, (string) ($accStrings['CreateIdx'] ?? 'Create Index'));
                        }
                    });
                    return [
                        'html' => $env->render('panels/acc_index.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'index_def_html' => $indexDef,
                        ]),
                        'js' => '',
                    ];
                }

                $modIndex = (string) ($vars['s_mod_index'] ?? '');
                if ($modIndex !== '') {
                    $indexDef = PanelRenderer::capture(static function () use ($modIndex, $accStrings): void {
                        if (function_exists('index_definition')) {
                            index_definition($modIndex, sprintf((string) ($accStrings['ModIdx'] ?? 'Modify %s'), $modIndex));
                        }
                    });
                    return [
                        'html' => $env->render('panels/acc_index.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'index_def_html' => $indexDef,
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $indices = is_array($vars['indices'] ?? null) ? $vars['indices'] : [];
                $indexOptions = PanelRenderer::capture(static function (): void {
                    build_index_options();
                });

                return [
                    'html' => $env->render('panels/acc_index.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'index_table_html' => ($indices !== [] && function_exists('get_index_table'))
                            ? (string) get_index_table($indices, $vars['s_index_order'] ?? 'name', $vars['s_index_dir'] ?? 'ASC')
                            : '',
                        'index_options_html' => $indexOptions,
                    ]),
                    'js' => '',
                ];

            case 'acc_domain':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['domain'])) {
                    return [
                        'html' => $env->render('panels/acc_domain.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('domain', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sColdefs = is_array($vars['s_coldefs'] ?? null) ? $vars['s_coldefs'] : [];

                if (isset($vars['dom_add_flag'])) {
                    $sCharsets = is_array($vars['s_charsets'] ?? null) ? $vars['s_charsets'] : [];
                    return [
                        'html' => $env->render('panels/acc_domain.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'collations_js_html' => js_collations($sCharsets),
                            'datatype_html' => get_datatype_definition('dom', (string) ($accStrings['CreateDom'] ?? 'Create Domain'), 1, true),
                            'constraint_html' => function_exists('get_domain_constraint')
                                ? (string) get_domain_constraint($sColdefs['dom'] ?? [])
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['dom_mod_flag'])) {
                    $modDomain = (string) ($vars['s_mod_domain'] ?? '');
                    return [
                        'html' => $env->render('panels/acc_domain.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'datatype_html' => get_datatype_definition('dom', sprintf((string) ($accStrings['ModDomain'] ?? 'Modify %s'), $modDomain)),
                            'constraint_html' => function_exists('get_domain_constraint')
                                ? (string) get_domain_constraint($sColdefs['dom'] ?? [], false)
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $sDomains = is_array($vars['s_domains'] ?? null) ? $vars['s_domains'] : [];
                $domainKeys = array_keys($sDomains);

                return [
                    'html' => $env->render('panels/acc_domain.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'has_domains' => $sDomains !== [],
                        'domain_table_html' => ($sDomains !== [] && function_exists('get_domain_table'))
                            ? (string) get_domain_table($sDomains)
                            : '',
                        'mod_select_html' => get_selectlist('acc_domain_mname', $domainKeys, null, true),
                        'del_select_html' => get_selectlist('acc_domain_dname', $domainKeys, null, true),
                    ]),
                    'js' => '',
                ];

            case 'acc_exc':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['exc'])) {
                    return [
                        'html' => $env->render('panels/acc_exc.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('exc', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sExcDefs = is_array($vars['s_exception_defs'] ?? null) ? $vars['s_exception_defs'] : [];

                if (isset($vars['exc_add_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_exc.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'labels' => $accStrings,
                            'buttons' => $buttonStrings,
                            'exc_name' => (string) ($sExcDefs['name'] ?? ''),
                            'exc_msg' => (string) ($sExcDefs['msg'] ?? ''),
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['exc_mod_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_exc.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'labels' => $accStrings,
                            'buttons' => $buttonStrings,
                            'mod_title' => sprintf((string) ($accStrings['ModExc'] ?? 'Modify %s'), (string) ($sExcDefs['name'] ?? '')),
                            'exc_msg' => (string) ($sExcDefs['msg'] ?? ''),
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $sExceptions = is_array($vars['s_exceptions'] ?? null) ? $vars['s_exceptions'] : [];

                return [
                    'html' => $env->render('panels/acc_exc.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'exc_table_html' => ($sExceptions !== [] && function_exists('get_exceptions_table'))
                            ? (string) get_exceptions_table($sExceptions, $vars['s_exceptions_order'] ?? 1, $vars['s_exceptions_dir'] ?? 'ASC')
                            : '',
                        'mod_select_html' => function_exists('get_exception_select') ? (string) get_exception_select('acc_exc_mod_name') : '',
                        'del_select_html' => function_exists('get_exception_select') ? (string) get_exception_select('acc_exc_del_name') : '',
                    ]),
                    'js' => '',
                ];

            case 'acc_trigger':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['trigger'])) {
                    return [
                        'html' => $env->render('panels/acc_trigger.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('trigger', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];

                if (isset($vars['trigger_add_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_trigger.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'trigger_def_html' => get_trigger_definition((string) ($accStrings['CreateTrig'] ?? 'Create Trigger')),
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['trigger_mod_flag'])) {
                    $sTrigDefs = is_array($vars['s_triggerdefs'] ?? null) ? $vars['s_triggerdefs'] : [];
                    return [
                        'html' => $env->render('panels/acc_trigger.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'trigger_def_html' => get_trigger_definition(sprintf((string) ($accStrings['ModTrig'] ?? 'Modify %s'), (string) ($sTrigDefs['name'] ?? ''))),
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $sTriggers = is_array($vars['s_triggers'] ?? null) ? $vars['s_triggers'] : [];
                $items = [];
                foreach ($sTriggers as $tname => $properties) {
                    if (!is_array($properties)) {
                        continue;
                    }
                    $name = (string) $tname;
                    $display = (string) ($properties['display'] ?? 'close');
                    $foldUrl = fold_detail_url('trigger', $display, $name, $name);
                    $html = ($display === 'open')
                        ? get_opened_trigger($name, $properties, $foldUrl)
                        : get_closed_detail($name, $foldUrl);
                    $items[] = ['name' => $name, 'html' => (string) $html];
                }

                $trigKeys = array_keys($sTriggers);
                return [
                    'html' => $env->render('panels/acc_trigger.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'trigger_items' => $items,
                        'trigger_count' => count($items),
                        'mod_select_html' => get_selectlist('acc_trigger_mod_name', $trigKeys, null, true),
                        'del_select_html' => get_selectlist('acc_trigger_del_name', $trigKeys, null, true),
                    ]),
                    'js' => '',
                ];

            case 'acc_proc':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['procedure'])) {
                    return [
                        'html' => $env->render('panels/acc_proc.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('procedure', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sProcDefs = is_array($vars['s_proceduredefs'] ?? null) ? $vars['s_proceduredefs'] : [];

                if (isset($vars['proc_add_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_proc.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'proc_def_html' => function_exists('get_procedure_definition')
                                ? (string) get_procedure_definition((string) ($accStrings['CreateProc'] ?? 'Create Procedure'), (string) ($sProcDefs['source'] ?? ''))
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['proc_mod_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_proc.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'proc_def_html' => function_exists('get_procedure_definition')
                                ? (string) get_procedure_definition(
                                    sprintf((string) ($accStrings['ModProc'] ?? 'Modify %s'), (string) ($sProcDefs['name'] ?? '')),
                                    (string) ($sProcDefs['source'] ?? '')
                                )
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $sProcs = is_array($vars['s_procedures'] ?? null) ? $vars['s_procedures'] : [];
                $items = [];
                foreach ($sProcs as $pname => $properties) {
                    if (!is_array($properties)) {
                        continue;
                    }
                    $name = (string) $pname;
                    $status = (string) ($properties['status'] ?? 'close');
                    $foldUrl = fold_detail_url('procedure', $status, $name, $name);
                    $html = ($status === 'open' && function_exists('get_opened_procedure'))
                        ? get_opened_procedure($name, $properties, $foldUrl)
                        : get_closed_detail($name, $foldUrl);
                    $items[] = ['name' => $name, 'html' => (string) $html];
                }

                $procKeys = array_keys($sProcs);
                return [
                    'html' => $env->render('panels/acc_proc.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'proc_items' => $items,
                        'proc_count' => count($items),
                        'mod_select_html' => get_selectlist('acc_proc_mod_name', $procKeys, null, true),
                        'del_select_html' => get_selectlist('acc_proc_del_name', $procKeys, null, true),
                    ]),
                    'js' => '',
                ];

            case 'acc_view':
                $sConfirmations = is_array($vars['s_confirmations'] ?? null) ? $vars['s_confirmations'] : [];
                if (isset($sConfirmations['view'])) {
                    return [
                        'html' => $env->render('panels/acc_view.html.twig', [
                            'confirm' => PanelRenderer::buildConfirmContext('view', '', $vars),
                        ]),
                        'js' => '',
                    ];
                }

                $accStrings = is_array($vars['acc_strings'] ?? null) ? $vars['acc_strings'] : [];
                $tbStrings = is_array($vars['tb_strings'] ?? null) ? $vars['tb_strings'] : [];
                $buttonStrings = is_array($vars['button_strings'] ?? null) ? $vars['button_strings'] : [];
                $sViewDefs = is_array($vars['s_viewdefs'] ?? null) ? $vars['s_viewdefs'] : [];

                if (isset($vars['view_add_flag'])) {
                    return [
                        'html' => $env->render('panels/acc_view.html.twig', [
                            'mode' => 'add',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'view_def_html' => function_exists('view_definition')
                                ? (string) view_definition((string) ($accStrings['CreateView'] ?? 'Create View'), $sViewDefs)
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (isset($vars['view_mod_flag'])) {
                    $viewdefs = is_array($vars['viewdefs'] ?? null) ? $vars['viewdefs'] : $sViewDefs;
                    return [
                        'html' => $env->render('panels/acc_view.html.twig', [
                            'mode' => 'mod',
                            'action_url' => $actionUrl,
                            'buttons' => $buttonStrings,
                            'view_def_html' => function_exists('view_definition')
                                ? (string) view_definition(sprintf((string) ($accStrings['ModView'] ?? 'Modify %s'), (string) ($sViewDefs['name'] ?? '')), $viewdefs)
                                : '',
                        ]),
                        'js' => '',
                    ];
                }

                if (empty($vars['s_connected'])) {
                    return ['html' => '', 'js' => ''];
                }

                $sTables = is_array($vars['s_tables'] ?? null) ? $vars['s_tables'] : [];
                $showCounts = !empty($vars['s_views_counts']);
                $items = [];
                foreach ($sTables as $viewname => $properties) {
                    if (!is_array($properties) || empty($properties['is_view'])) {
                        continue;
                    }
                    $name = (string) $viewname;
                    $title = ($showCounts && isset($properties['count']))
                        ? $name . '&nbsp;[' . $properties['count'] . ']'
                        : $name;
                    $status = (string) ($properties['status'] ?? 'close');
                    $foldUrl = fold_detail_url('view', $status, $name, $title);
                    $html = ($status === 'open' && function_exists('get_opened_view'))
                        ? get_opened_view($name, $title, $foldUrl)
                        : get_closed_detail($title, $foldUrl);
                    $items[] = ['name' => $name, 'html' => (string) $html];
                }

                return [
                    'html' => $env->render('panels/acc_view.html.twig', [
                        'mode' => 'list',
                        'action_url' => $actionUrl,
                        'labels' => $accStrings,
                        'buttons' => $buttonStrings,
                        'disp_counts_label' => (string) ($tbStrings['DispCounts'] ?? 'Display counts'),
                        'show_counts' => $showCounts,
                        'view_items' => $items,
                        'view_count' => count($items),
                        'mod_select_html' => get_table_selectlist('acc_modview_name', ['owner', 'views'], null, true),
                        'del_select_html' => get_table_selectlist('acc_delview_name', ['owner', 'views'], null, true),
                    ]),
                    'js' => '',
                ];
        }

        return null;
    }
}
