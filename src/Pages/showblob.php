<?php
// Purpose        displays the blob specified through the GET/POST variables via Twig 3
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

require './inc/script_start.inc.php';

if (empty($s_connected)) {
    if (!empty($GLOBALS['fbwa_slim_request'])) {
        $GLOBALS['fbwa_status_code'] = 403;
        $GLOBALS['fbwa_content_type'] = 'text/plain; charset=UTF-8';
        echo 'Not connected';
        return;
    }
    http_response_code(403);
    die('Not connected');
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $table = (string) get_request_data('table', 'GET');
    $col = (string) get_request_data('col', 'GET');
    $where = (string) get_request_data('where', 'GET');
} else {
    $table = (string) get_request_data('table');
    $col = (string) get_request_data('col');
    $where = (string) get_request_data('where');

    $req_blobtype = (string) get_request_data('blobtype');
    if (in_array($req_blobtype, $blob_types, true) || $req_blobtype === '') {
        $s_wt['blob_as'][$col] = $req_blobtype;
    }
}

$system_tables = get_system_tables(SERVER_FAMILY, SERVER_VERSION);
$is_valid_table = fb_validate_table_name($table) || in_array($table, $system_tables, true);
if (!$is_valid_table) {
    if (!empty($GLOBALS['fbwa_slim_request'])) {
        $GLOBALS['fbwa_status_code'] = 400;
        $GLOBALS['fbwa_content_type'] = 'text/plain; charset=UTF-8';
        echo 'Invalid table name';
        return;
    }
    http_response_code(400);
    die('Invalid table name');
}

$allowed_cols = isset($s_fields[$table]) ? table_columns($table) : get_table_fields($table);
if (!in_array($col, $allowed_cols, true)) {
    if (!empty($GLOBALS['fbwa_slim_request'])) {
        $GLOBALS['fbwa_status_code'] = 400;
        $GLOBALS['fbwa_content_type'] = 'text/plain; charset=UTF-8';
        echo 'Invalid column name';
        return;
    }
    http_response_code(400);
    die('Invalid column name');
}

$parsed_where = fb_parse_simple_where($where, $allowed_cols);
if ($parsed_where === false) {
    if (!empty($GLOBALS['fbwa_slim_request'])) {
        $GLOBALS['fbwa_status_code'] = 400;
        $GLOBALS['fbwa_content_type'] = 'text/plain; charset=UTF-8';
        echo 'Invalid WHERE clause';
        return;
    }
    http_response_code(400);
    die('Invalid WHERE clause');
}

$quoted_table = fb_quote_identifier($table);
$quoted_col = fb_quote_identifier($col);

$imageurl = 'showimage.php?where=' . urlencode($where) . '&table=' . urlencode($table) . '&col=' . urlencode($col) . '&' . uniqid('UNIQ_');

$blob = get_blob_content(
    sprintf('SELECT %s FROM %s WHERE %s', $quoted_col, $quoted_table, $parsed_where['sql']),
    $parsed_where['params']
);

$selectedBlobType = isset($s_wt['blob_as'][$col]) ? (string) $s_wt['blob_as'][$col] : '';
$blobas = $selectedBlobType !== '' ? $selectedBlobType : 'hex';
$mode = match ($blobas) {
    'png', 'jpg', 'gif' => 'image',
    'text' => 'text',
    'html' => 'html',
    default => 'hex',
};

$twig = \FirebirdWebAdmin\View\TwigFactory::create();
echo $twig->render('showblob.html.twig', [
    'title' => build_title(sprintf('Blob from %s %s', $table, $where), false),
    'charset' => (string) ($GLOBALS['charset'] ?? 'UTF-8'),
    'bg_color' => (string) ($s_cust['color']['area'] ?? '#FFFFFF'),
    'resize_js_html' => js_window_resize(BLOB_WINDOW_WIDTH, BLOB_WINDOW_HEIGHT),
    'action_url' => url_session($_SERVER['SCRIPT_NAME'], false),
    'table' => $table,
    'col' => $col,
    'where' => $where,
    'blobtype_select_html' => get_selectlist('blobtype', $blob_types, $selectedBlobType, true),
    'mode' => $mode,
    'image_url' => $imageurl,
    'content' => (string) fb_to_html_charset($blob),
    'hex_rows' => $mode === 'hex' ? \FirebirdWebAdmin\View\HexDumper::formatRows((string) $blob) : [],
]);
