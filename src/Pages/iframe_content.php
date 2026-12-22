<?php
if (!function_exists('get_iframejob')) {
function get_iframejob($iframejobs, $key)
{
    if (isset($iframejobs[$key])) {
        return $iframejobs[$key];
    }

    return  false;
}

function iframe_content($content, $error)
{
    $twig = \FirebirdWebAdmin\View\TwigFactory::create();

    return $twig->render('iframe_content.html.twig', [
        'title' => 'FirebirdWebAdmin ' . VERSION,
        'charset' => (string) ($GLOBALS['charset'] ?? 'UTF-8'),
        'error_label' => (string) ($GLOBALS['info_strings']['Error'] ?? 'Error'),
        'error' => (string) $error,
        'content' => (string) $content,
    ]);
}
}

// Purpose        display output for backup, restore, metadata and dbstats processes
//                ubside of an iframe
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

// do not overwrite $s_referer in script_start.inc.php
$no_session_referer = true;

require './inc/script_start.inc.php';

$key = get_request_data('key', 'GET');

if ($job = get_iframejob($s_iframejobs, $key)) {
    $job_panels = array(
        'metadata' => 'db_meta',
        'dbstat' => 'adm_dbstat',
        'backup' => 'adm_backup',
        'restore' => 'adm_restore',
        'export' => 'dt_export',
    );
    $job_type = isset($job['job']) ? $job['job'] : '';
    if (!isset($job_panels[$job_type]) || !have_panel_permissions($s_login['user'], $job_panels[$job_type], true)) {
        echo iframe_content('', 'Forbidden');
        unset($s_iframejobs[$key]);
        globalize_session_vars();
        if (!empty($GLOBALS['fbwa_slim_request'])) {
            $GLOBALS['fbwa_status_code'] = 403;
            return;
        }
        http_response_code(403);
        exit;
    }

    $content = '';
    $error = '';

    switch ($job_type) {
    case 'metadata':
        list($content, $error) = isql_get_metadata($s_login['user'], $s_login['password'], $s_login['database'], $s_login['host']);
        $content = implode("\n", $content);
        break;

    case 'dbstat':
        if (($service = fbird_service_attach($s_login['host'], $s_login['user'], $s_login['password'])) != false) {
            $content = fbird_db_info($service, $s_login['database'], (int) $job['option']);
            $content = trim(str_replace(array(chr(0x01), "\n\n"), array('', "\n"), (string) $content));
            fbird_service_detach($service);
        } else {
            $error = fbird_errmsg();
        }
        break;

    case 'backup':
        if (($service = fbird_service_attach($s_login['host'], $s_login['user'], $s_login['password'])) != false) {
            $content = fbird_backup($service, $job['source'], $job['target'], (int) $job['options'], true);
            $content = str_replace(array(chr(0x01).chr(0x0a), 'gbak: '), '', (string) $content);
            fbird_service_detach($service);
        } else {
            $error = fbird_errmsg();
        }
        break;

    case 'restore':
        if (($service = fbird_service_attach($s_login['host'], $s_login['user'], $s_login['password'])) != false) {
            $content = fbird_restore($service, $job['source'], $job['target'], (int) $job['options'], true);
            $content = str_replace(array(chr(0x01).chr(0x0a), 'gbak: '), '', (string) $content);
            fbird_service_detach($service);

            // try to connect the restored database
            if ($job['connect']) {
                $s_login['database'] = $job['target'];
                if (!empty($s_sysdba_pw)) {
                    $s_login['user'] = 'SYSDBA';
                    $s_login['password'] = $s_sysdba_pw;
                }

                if ($dbhandle = db_connect()) {
                    // connected successfully  
                    $s_connected = true;
                    remove_edit_panels();
                } else {
                    // connect failed 
                    $error = $info_strings['FBError'].': '.fbird_errmsg();
                    $s_login['password'] = '';
                    $s_connected = false;
                }
                cleanup_session();
            }
        } else {
            $error = fbird_errmsg();
        }
        break;

    case 'export':

        include_once './inc/export.inc.php';

        ob_start();
        export_data($job['data']);
        $content = ob_get_contents();
        ob_end_clean();
        break;
    }

    echo iframe_content($content, $error);

    unset($s_iframejobs[$key]);
    globalize_session_vars();
}
