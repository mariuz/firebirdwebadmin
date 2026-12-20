<?php
require('./inc/script_start.inc.php');

$settings_changed = false;

if (isset($_POST['usr_cust_save'])) {

    $old_settings = $s_cust;

    $s_cust['language'] = sanitize_language_name(get_request_data('usr_cust_language'));
    $s_cust['askdel'] = get_request_data('usr_cust_askdel') == $usr_strings['Yes'] ? 1 : 0;

    $settings_changed = true;
}

// reset the customizing values to the configuration defaults
if (isset($_POST['usr_cust_defaults'])) {

    $old_settings = $s_cust;
    $s_cust = get_customize_defaults(isset($s_useragent) ? $s_useragent : null);

    $settings_changed = true;
}

if ($settings_changed === true && isset($old_settings)) {

    if ($old_settings['language'] != $s_cust['language']) {

        include(get_language_file('./lang', $s_cust['language']));
        fix_language($s_cust['language']);
    }

    set_customize_cookie($s_cust);

    // force reloading of the stylesheet
    $s_stylesheet_etag = '';
}

globalize_session_vars();

// Redirect back to referer, but validate it first to prevent header injection and open redirect
$referer = isset($_SERVER["HTTP_REFERER"]) ? str_replace(array("\r", "\n"), '', $_SERVER["HTTP_REFERER"]) : 'database.php';
$referer_host = parse_url($referer, PHP_URL_HOST);
$referer_scheme = parse_url($referer, PHP_URL_SCHEME);
$current_host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);

// Allow same-origin absolute http(s) URLs or safe relative URLs (reject protocol-relative //)
if (filter_var($referer, FILTER_VALIDATE_URL) && in_array($referer_scheme, array('http', 'https'), true)) {
    if ($referer_host !== null && $current_host !== null && strcasecmp($referer_host, $current_host) === 0) {
        header("Location: " . $referer);
    } else {
        header("Location: database.php");
    }
} elseif (preg_match('#^/(?!/|\\\\)#', $referer)) {
    header("Location: " . $referer);
} else {
    header("Location: database.php");
}
exit;