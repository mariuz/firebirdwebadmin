<?php

// Define Firebird constants if the extension is not loaded
if (!defined('IBASE_COMMITTED')) {
    define('IBASE_COMMITTED', 8);
}
if (!defined('IBASE_NOWAIT')) {
    define('IBASE_NOWAIT', 256);
}
if (!defined('IBASE_READ')) {
    define('IBASE_READ', 2);
}
if (!defined('IBASE_WRITE')) {
    define('IBASE_WRITE', 4);
}
if (!defined('IBASE_STS_HDR_PAGES')) {
    define('IBASE_STS_HDR_PAGES', 1);
}
if (!defined('IBASE_FETCH_BLOBS')) {
    define('IBASE_FETCH_BLOBS', 1);
}

// Load Composer or fallback PSR-4 autoloader for FirebirdWebAdmin\
require_once __DIR__ . '/../src/autoload.php';

// Load project files manually in correct order after constants are defined
require_once __DIR__ . '/../inc/configuration.inc.php';
require_once __DIR__ . '/../inc/functions.inc.php';
require_once __DIR__ . '/../inc/session.inc.php';
require_once __DIR__ . '/../inc/javascript.inc.php';
require_once __DIR__ . '/../inc/firebird.inc.php';
require_once __DIR__ . '/../inc/export.inc.php';
require_once __DIR__ . '/../inc/triggers.inc.php';

// Load language file needed for some tests
if (!defined('LANGUAGE')) {
    define('LANGUAGE', 'english');
}
require_once __DIR__ . '/../lang/english.inc.php';

// Export language arrays to $GLOBALS since PHPUnit loads bootstrap inside a method scope
$GLOBALS['WARNINGS'] = $WARNINGS;
$GLOBALS['ERRORS'] = $ERRORS;
$GLOBALS['MESSAGES'] = $MESSAGES;
$GLOBALS['charset'] = $charset;
$GLOBALS['dt_strings'] = $dt_strings;
$GLOBALS['menu_strings'] = $menu_strings;
$GLOBALS['button_strings'] = $button_strings;
$GLOBALS['ptitle_strings'] = $ptitle_strings;
$GLOBALS['sql_strings'] = $sql_strings;
$GLOBALS['adm_strings'] = $adm_strings;
$GLOBALS['usr_strings'] = $usr_strings;
$GLOBALS['HIDE_PANELS'] = isset($HIDE_PANELS) && is_array($HIDE_PANELS) ? $HIDE_PANELS : [];
