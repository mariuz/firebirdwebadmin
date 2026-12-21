<?php
// File           script_end.inc.php / FirebirdWebAdmin
// Purpose        render the full page via Twig 3 (Bootstrap 5) and finalize session
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

$title = build_title($menu_strings[$s_page]);
$twigEnv = \FirebirdWebAdmin\View\TwigFactory::create();

// Build structured panel descriptors, rendering migrated panels via Twig 3
$rendered_panels = [];
$hide_panels = (isset($HIDE_PANELS) && is_array($HIDE_PANELS)) ? $HIDE_PANELS : [];

foreach ($panels as $nr => $panel) {
    // Respect the $HIDE_PANELS configuration
    if (
        in_array($panel[0], $hide_panels, true)
        && ($s_login['user'] != 'SYSDBA' || SYSDBA_GET_ALL == false || $s_connected == false)
    ) {
        continue;
    }

    $is_open = ($panel[2] == 'open' || ($panel[0] == 'info' && critical_error()));
    $body_html = '';

    if ($is_open) {
        if (preg_match('/dt_(edit|delete)([0-9]+)/', $panel[0], $matches)) {
            $instance = $matches[2];
            if ($matches[1] === 'edit') {
                $rendered = \FirebirdWebAdmin\View\PanelRenderer::render('dt_edit', get_defined_vars(), $twigEnv);
                $body_html = $rendered['html'];
                $js_stack .= $rendered['js'];
            } else {
                $subject = 'row';
                $rendered = \FirebirdWebAdmin\View\PanelRenderer::render('confirm', get_defined_vars(), $twigEnv);
                $body_html = $rendered['html'];
            }
        } elseif (\FirebirdWebAdmin\View\PanelRenderer::supports($panel[0])) {
            $rendered = \FirebirdWebAdmin\View\PanelRenderer::render($panel[0], get_defined_vars(), $twigEnv);
            $body_html = $rendered['html'];
            $js_stack .= $rendered['js'];
        } else {
            ob_start();
            include './panels/' . $panel[0] . '.php';
            $body_html = (string) ob_get_clean();
        }
    }

    $rendered_panels[] = [
        'nr' => (int) $nr,
        'name' => (string) $panel[0],
        'title' => (string) $panel[1],
        'is_open' => $is_open,
        'open_url' => url_session('toggle_fold_panel.php?p=' . $nr . '&d=open', false),
        'open_label' => (string) ($ptitle_strings['Open'] ?? 'Open'),
        'close_label' => (string) ($ptitle_strings['Close'] ?? 'Close'),
        'body_html' => $body_html,
    ];
}

// Close the database connection once panel rendering finishes
if (isset($dbhandle)) {
    \FirebirdWebAdmin\Database\FirebirdConnection::close($dbhandle);
}

$debug_footer_html = '';
if (defined('DEBUG') && DEBUG === true) {
    ob_start();
    echo "<td width=\"20%\">&nbsp;</td><td><div align=\"left\">\n";
    show_time_consumption($start_time, microtime());
    echo '<a href="' . url_session('./inc/display_variable.php?var=SESSION') . '" target="_blank">[ Session ]</a>' . "\n";
    echo '<a href="' . url_session('./inc/display_variable.php?var=POST') . '" target="_blank">[ POST ]</a>' . "\n";
    echo '<a href="' . url_session('./inc/display_variable.php?var=GET') . '" target="_blank">[ GET ]</a>' . "\n";
    echo '<a href="' . url_session('./inc/kill_session.php?csrf=' . urlencode(csrf_token())) . '">[ kill session ]</a>' . "\n";
    $s_POST = $_POST;
    $s_GET = $_GET;
    echo "</div>\n</td>";
    $debug_footer_html = (string) ob_get_clean();
}

$footer_scripts_html = js_global_variables() . js_request_close_panel() . $js_stack;

echo \FirebirdWebAdmin\View\PageRenderer::render([
    'title' => $title,
    'charset' => $GLOBALS['charset'] ?? 'UTF-8',
    'version' => VERSION,
    'year' => (int) date('Y'),
    'connected' => (bool) $s_connected,
    'active_page' => $s_page,
    'login' => $s_login,
    'nav_items' => \FirebirdWebAdmin\View\PageRenderer::buildNavItems($menu_strings),
    'labels' => [
        'role' => $db_strings['Role'] ?? 'Role',
        'host' => $db_strings['Host'] ?? 'Host',
        'database' => $db_strings['Database'] ?? 'Database',
        'logout' => $button_strings['Logout'] ?? 'Logout',
        'settings' => $ptitle_strings['usr_cust'] ?? 'Customizing',
    ],
    'alerts' => \FirebirdWebAdmin\View\PageRenderer::buildAlerts([
        'info_strings' => $info_strings,
        's_page' => $s_page,
        'binary_output' => $binary_output ?? null,
        'fb_error' => $fb_error ?? '',
        'binary_error' => $binary_error ?? '',
        'error' => $error ?? '',
        'php_error' => $php_error ?? '',
        'warning' => $warning ?? '',
        'message' => $message ?? '',
        'externcmd' => $externcmd ?? '',
        'debug' => $debug ?? [],
    ]),
    'panels' => $rendered_panels,
    'debug_footer_html' => $debug_footer_html,
    'footer_scripts_html' => $footer_scripts_html,
    'settings_modal' => [
        'title' => $ptitle_strings['usr_cust'] ?? 'Customizing',
        'cookies_missing' => empty($_COOKIE),
        'cookies_needed_html' => $MESSAGES['COOKIES_NEEDED'] ?? '',
        'appearance_label' => $usr_strings['Appearance'] ?? 'Appearance',
        'language_label' => $usr_strings['Language'] ?? 'Language',
        'language_select_html' => get_selectlist('usr_cust_language', get_customize_languages(), $s_cust['language']),
        'attitude_label' => $usr_strings['Attitude'] ?? 'Attitude',
        'askdel_label' => $usr_strings['AskDel'] ?? 'Ask before delete',
        'askdel_select_html' => get_selectlist(
            'usr_cust_askdel',
            [$usr_strings['Yes'], $usr_strings['No']],
            ($s_cust['askdel'] == 1 ? $usr_strings['Yes'] : $usr_strings['No'])
        ),
        'save_label' => $button_strings['Save'] ?? 'Save',
        'defaults_label' => $button_strings['Defaults'] ?? 'Defaults',
        'close_label' => $ptitle_strings['Close'] ?? 'Close',
    ],
], $twigEnv);

if (DEBUG_HTML) {
    $fname = TMPPATH . substr_replace(basename($_SERVER['SCRIPT_NAME']), 'html', -3);
    write_output_buffer($fname);
}

globalize_session_vars();

//
// check the global error-variables
//
if (!function_exists('critical_error')) {
    function critical_error()
    {
        return !empty($GLOBALS['error'])
            || !empty($GLOBALS['fb_error'])
            || !empty($GLOBALS['php_error'])
            || !empty($GLOBALS['externcmd']);
    }
}
