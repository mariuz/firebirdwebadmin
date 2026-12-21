<?php
// Purpose        includes and initialisations needed in every main script
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

require_once './inc/configuration.inc.php';

ini_set('log_errors', 'On');
if (defined('DEBUG') && DEBUG) {
    ini_set('display_errors', 'On');
    $start_time = @microtime();
}

require_once './inc/functions.inc.php';

fbwa_start_session();
if (empty($GLOBALS['fbwa_slim_request']) || PHP_SAPI !== 'cli') {
    set_error_handler('error_handler');
}

require get_language_file('./lang/');
require_once './inc/session.inc.php';
require_once './inc/firebird.inc.php';
require_once './inc/panel_elements.inc.php';
require_once './inc/javascript.inc.php';

if (DEBUG || DEBUG_HTML) {
    require_once './inc/debug_funcs.inc.php';
}

if (!extension_loaded('interbase') && !extension_loaded('firebird') && !function_exists('fbird_connect') && PHP_SAPI !== 'cli') {
    die($ERRORS['NO_IBASE_MODULE']);
}

if (!isset($_SESSION['s_init'])
    || ($_SESSION['s_cookies'] === 'untested')
) {
    initialize_session();
    fallback_session();
} else {
    localize_session_vars();
}

if (!isset($no_session_referer) || $no_session_referer !== true) {
    // save referer in the session using SCRIPT_NAME (not PATH_INFO-tainted PHP_SELF)
    $s_referer = !empty($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/database.php';
}

// Ensure CSRF token exists and validate it on all state-changing POST requests
csrf_token();
if (empty($GLOBALS['fbwa_slim_request'])) {
    if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST') {
        if (!verify_csrf_token()) {
            http_response_code(403);
            die('Invalid or missing CSRF token');
        }
    }

    send_http_headers();
}

// warnings and messages are collected in this strings, the output happens in panels/info.php
$message = '';
$warning = '';
$error = '';
$fb_error = '';
$php_error = '';
$debug = array();
$externcmd = '';

// this string is filled in the panels and echoed in script_end.inc.php
// to avoid problems ns4.7 has with javascript inside of tables
$js_stack = '';

// the different tasks storing their sql-statements in this string
// for joint execution just before the panel-output
$sql = '';

// connecting the database, the handle is used as a global variable,
// the connection is closed in inc/script_end.inc.php
if ($s_connected == true && !isset($_GET['unconnected'])) {
    $dbhandle = db_connect();

    if ($dbhandle === false) {
        $fb_error = fbird_errmsg();
        $s_connected = false;
        $s_tables_valid = false;
        $s_wt['table'] = '';
    }

    if (empty($s_charsets)) {
        $s_charsets = get_charsets();
    }
}

// determine server family and version
list($family, $version) = server_info($s_login['server']);
if (!defined('SERVER_FAMILY')) {
    define('SERVER_FAMILY', $family);
}
if (!defined('SERVER_VERSION')) {
    define('SERVER_VERSION', $version);
}

if ($s_binpath != BINPATH) {

    // check the availabillity of the isql binary
    if (!is_dir(BINPATH)
        || (!is_file(BINPATH.'isql') && !is_file(BINPATH.'isql-fb') && !is_file(BINPATH.'isql.exe'))
    ) {
        $warning = sprintf($WARNINGS['BAD_ISQLPATH'], BINPATH);
    }

    // check if TMPPATH is an existing, writeable directory
    if (!is_dir(TMPPATH) || !is_writeable(TMPPATH)) {
        $warning .= sprintf($WARNINGS['BAD_TMPPATH'], TMPPATH);
    }

    $s_binpath = BINPATH;
}

if (DEBUG_HTML) {
    ob_start();
}
