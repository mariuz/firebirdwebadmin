<?php
// File           inc/display_variable.php / FirebirdWebAdmin
// Purpose        print variable content for debugging purpose
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

require './configuration.inc.php';

if (!defined('DEBUG') || DEBUG !== true) {
    http_response_code(403);
    exit('Forbidden');
}

require './debug_funcs.inc.php';

session_start();

$var = isset($_GET['var']) ? $_GET['var'] : '';
switch ($var) {
    case 'SESSION':
        $display = $_SESSION;
        break;
    case 'POST':
    case 'GET':
        $display = isset($_SESSION['s_'.$var]) ? $_SESSION['s_'.$var] : null;
        break;
    default:
        $display = null;
}

if (is_array($display)) {
    array_walk_recursive($display, function (&$value, $key) {
        if (is_string($key) && preg_match('/(password|_pw$|sysdba_pw)/i', $key)) {
            $value = '[REDACTED]';
        }
    });
}

debug_var($display);
