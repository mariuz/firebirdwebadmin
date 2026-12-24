<?php
// Purpose        called by showblob to load the given blob and display the data as an image
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


// GET-Variables specifying the blob
//
//       $table: table containing the blob
//       $col  : column containing the blob
//       $where: sql-where-clause specifying the primary keys to fetch the blob

require_once './inc/configuration.inc.php';
require_once './inc/session.inc.php';
require_once './inc/functions.inc.php';
require_once './inc/firebird.inc.php';

fbwa_start_session();
localize_session_vars();

require get_language_file('./lang', isset($s_cust['language']) ? $s_cust['language'] : LANGUAGE);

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

list($family, $version) = server_info(isset($s_login['server']) ? $s_login['server'] : '');
if (!defined('SERVER_FAMILY')) {
    define('SERVER_FAMILY', $family);
}
if (!defined('SERVER_VERSION')) {
    define('SERVER_VERSION', $version);
}

$dbhandle = db_connect()
     or fb_error();

$table = isset($_GET['table']) ? trim((string) $_GET['table']) : '';
$col = isset($_GET['col']) ? trim((string) $_GET['col']) : '';
$where = isset($_GET['where']) ? trim((string) $_GET['where']) : '';

$abortImage = static function (int $status, string $msg) use ($dbhandle): void {
    \FirebirdWebAdmin\Database\FirebirdConnection::close($dbhandle);
    if (!empty($GLOBALS['fbwa_slim_request'])) {
        $GLOBALS['fbwa_status_code'] = $status;
        $GLOBALS['fbwa_content_type'] = 'text/plain; charset=UTF-8';
        echo $msg;
        return;
    }
    http_response_code($status);
    die($msg);
};

$system_tables = get_system_tables(SERVER_FAMILY, SERVER_VERSION);
if (!fb_validate_table_name($table) && !in_array($table, $system_tables, true)) {
    $abortImage(400, 'Invalid table name');
    return;
}

$allowed_cols = isset($s_fields[$table]) ? table_columns($table) : get_table_fields($table);
if (!in_array($col, $allowed_cols, true)) {
    $abortImage(400, 'Invalid column name');
    return;
}

$parsed_where = fb_parse_simple_where($where, $allowed_cols);
if ($parsed_where === false) {
    $abortImage(400, 'Invalid WHERE clause');
    return;
}

$blob_type = isset($s_wt['blob_as'][$col]) ? $s_wt['blob_as'][$col] : '';
$mime_map = array(
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'gif' => 'image/gif',
);
if (!isset($mime_map[$blob_type])) {
    $abortImage(415, 'Unsupported image type');
    return;
}

$quoted_table = fb_quote_identifier($table);
$quoted_col = fb_quote_identifier($col);

$sql = sprintf('SELECT %s FROM %s WHERE %s', $quoted_col, $quoted_table, $parsed_where['sql']);
$blob = get_blob_content($sql, $parsed_where['params']);
\FirebirdWebAdmin\Database\FirebirdConnection::close($dbhandle);

if (!empty($GLOBALS['fbwa_slim_request'])) {
    $GLOBALS['fbwa_content_type'] = $mime_map[$blob_type];
} else {
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mime_map[$blob_type]);
}

echo $blob;
