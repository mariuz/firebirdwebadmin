<?php
// File           session.inc.php / FirebirdWebAdmin
// Purpose        compatibility facade delegating session state to FirebirdWebAdmin\Core\SessionStore
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

use FirebirdWebAdmin\Core\SessionStore;

//
// enforce HTTPS redirect if configured and record cookie status
// (never leak session_id() in URL query strings)
//
function fallback_session()
{
    if (PROTOCOL == 'https' && !fbwa_is_https()) {
        $script = !empty($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/database.php';
        $host = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost';
        redirect('https://' . $host . $script);
        exit;
    }

    $_SESSION['s_cookies'] = isset($_COOKIE[SESSION_NAME]) ? true : false;
    $GLOBALS['s_cookies'] = $_SESSION['s_cookies'];
}

//
// prepare a URL for HTML output (without appending session_id to URLs)
//
function url_session($url, $html_escape = true)
{
    $url = (string) $url;
    if ($html_escape) {
        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    return $url;
}

//
// register all sessionvars and assign default values
//
function initialize_session()
{
    $ptitleStrings = (isset($GLOBALS['ptitle_strings']) && is_array($GLOBALS['ptitle_strings']))
        ? $GLOBALS['ptitle_strings']
        : array();
    $admStrings = (isset($GLOBALS['adm_strings']) && is_array($GLOBALS['adm_strings']))
        ? $GLOBALS['adm_strings']
        : array();
    $hidePanels = (isset($GLOBALS['HIDE_PANELS']) && is_array($GLOBALS['HIDE_PANELS']))
        ? $GLOBALS['HIDE_PANELS']
        : array();

    $cookie = get_customize_cookie_name();
    $cookieValue = (isset($_COOKIE[$cookie]) && is_string($_COOKIE[$cookie])) ? $_COOKIE[$cookie] : null;

    SessionStore::initialize($ptitleStrings, $admStrings, $hidePanels, $cookieValue);
}

//
// copy all sessionvars from $_SESSION[] into $GLOBALS
//
function localize_session_vars()
{
    SessionStore::hydrateGlobals();
}

//
// store the global vars into the session
//
function globalize_session_vars()
{
    SessionStore::persistGlobals();
}

//
// reset the session variables which depend on the connected database
//
function cleanup_session()
{
    SessionStore::cleanupConnectionState();
}
