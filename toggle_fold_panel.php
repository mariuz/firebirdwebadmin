<?php
// Purpose        set s_xyz_panels[][2]["open"|"close"] and redirect to $HTTP_REFERER
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

// GET-Parameter:  $p       index of panel to open/close
//                 $d       the string "open" or "close"


include './inc/configuration.inc.php';
include './inc/session.inc.php';
include './inc/functions.inc.php';

fbwa_start_session();
localize_session_vars();

include get_language_file('./lang', isset($s_cust['language']) ? $s_cust['language'] : LANGUAGE);

// some browsers may fail with the dynamically inserted html
if (!isset($_GET['p']) || !isset($_GET['d']) || empty($_SESSION['s_page'])) {
    redirect(url_session($s_referer, false));
}

$p = $_GET['p'];
$d = $_GET['d'];

// calculate the panel name against an allowlist of known pages
$page_key = strtolower((string) $_SESSION['s_page']);
$pvar = 's_'.$page_key.'_panels';

if (in_array($pvar, panel_array_names(), true)
    && ctype_digit((string) $p)
    && isset(${$pvar}[(int) $p])
    && ($d === 'open' || $d === 'close')
) {
    ${$pvar}[(int) $p][2] = $d;
}

set_customize_cookie($s_cust);

globalize_session_vars();

redirect(url_session($s_referer, false));
