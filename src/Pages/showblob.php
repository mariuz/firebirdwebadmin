<?php
// Purpose        displays the blob specified through the GET-varibles
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


// GET-Variables specifying the blob to display:
//
//       $table: table containing the blob
//       $col  : column containing the blob
//       $where: sql-where-clause specifying the primary keys to fetch the blob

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
    $table = get_request_data('table', 'GET');
    $col = get_request_data('col', 'GET');
    $where = get_request_data('where', 'GET');
} else {
    $table = get_request_data('table');
    $col = get_request_data('col');
    $where = get_request_data('where');

    $req_blobtype = get_request_data('blobtype');
    if (in_array($req_blobtype, $blob_types, true) || $req_blobtype === '') {
        $s_wt['blob_as'][$col] = $req_blobtype;
    }
}

$system_tables = get_system_tables(SERVER_FAMILY, SERVER_VERSION);
$is_valid_table = fb_validate_table_name($table) || in_array($table, $system_tables, true);
if (!$is_valid_table) {
    http_response_code(400);
    die('Invalid table name');
}

$allowed_cols = isset($s_fields[$table]) ? table_columns($table) : get_table_fields($table);
if (!in_array($col, $allowed_cols, true)) {
    http_response_code(400);
    die('Invalid column name');
}

$parsed_where = fb_parse_simple_where($where, $allowed_cols);
if ($parsed_where === false) {
    http_response_code(400);
    die('Invalid WHERE clause');
}

$quoted_table = fb_quote_identifier($table);
$quoted_col = fb_quote_identifier($col);

$imageurl = 'showimage.php?where='.urlencode($where).'&table='.urlencode($table).'&col='.urlencode($col);
$imageurl .= '&'.uniqid('UNIQ_');

$blob = get_blob_content(
    sprintf('SELECT %s FROM %s WHERE %s', $quoted_col, $quoted_table, $parsed_where['sql']),
    $parsed_where['params']
);

$title = htmlspecialchars(build_title(sprintf('Blob from %s %s', $table, $where), false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
echo html_head($title)
   .'<body bgcolor="'.htmlspecialchars((string) $s_cust['color']['area'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."\">\n"
   .js_window_resize(BLOB_WINDOW_WIDTH, BLOB_WINDOW_HEIGHT)
   .'<form method="post" action="'.url_session($_SERVER['SCRIPT_NAME']).'" name="showblob_form">'."\n"
   .csrf_field()
   .hidden_field('table', $table)
   .hidden_field('col', $col)
   .hidden_field('where', $where)
   ."<table>\n<tr>\n<td>\n"
   .get_selectlist('blobtype', $blob_types, $s_wt['blob_as'][$col], true)
   ."</td>\n<td>\n"
   .'<input type="submit" name="change_blobtype" value="Change Type">'."\n"
   ."</td>\n<td width=\"50\">\n</td>\n<td>\n"
   .'<input type="button" value="Close" data-action="close-window">'."\n"
   ."</td>\n</tr>\n<table>\n"
   ."</form>\n";

$blobas = isset($s_wt['blob_as'][$col])  &&  $s_wt['blob_as'][$col] != ''
        ? $s_wt['blob_as'][$col]
        : 'hex';
switch ($blobas) {
    case 'png':
    case 'jpg':
    case 'gif':
        echo '<img src="'.$imageurl."\">\n";
        break;
    case 'text':
        echo '<pre align="left">'.fb_escape_html($blob)."</pre>\n";
        break;
    case 'html':
        // Note: Displaying HTML blob content with escaping to prevent XSS attacks.
        // The HTML will be shown as plain text. To render actual HTML, this feature
        // should only be used with trusted blob data in a controlled environment.
        echo fb_escape_html($blob);
        break;
    case 'hex':
        echo hex_view($blob);
        break;
}

echo "</body>\n"
   ."</html>\n";

if (!function_exists('hex_view')) {
function hex_view($data)
{
    global $s_cust;

    $len = strlen($data);
    $lines = ceil($len / 16);
    $offset = $values = $ascii = '';
    $p = 0;
    for ($i = 1; $i <= $lines; ++$i) {
        $offset .= sprintf('%08x', $p);

        for ($j = 0; $j < 16; ++$j) {
            if ($p > $len - 1) {
                break;
            }
            $values .= sprintf('%02x', ord($data[$p])).'&nbsp;';
            $ascii  .= hex2ascii($data[$p]);
            ++$p;
        }

        $offset .= "<br>\n";
        $values .= "<br>\n";
        $ascii  .= "<br>\n";
    }

    return "<table>\n<tr>\n"
         ."<td>\n<table>\n<tr>\n<td bgcolor=\"".$s_cust['color']['area']."\" class=\"hex\">\n"
         .$offset
         ."</td>\n</tr>\n</table>\n</td>\n"
         ."<td>\n<table>\n<tr>\n<td class=\"hex\">\n"
         .$values
         ."</td>\n</tr>\n</table>\n</td>\n"
         ."<td>\n<table>\n<tr>\n<td bgcolor=\"".$s_cust['color']['area']."\" class=\"hex\">\n"
         .$ascii
         ."</td>\n</tr>\n</table>\n</td>\n"
         ."</tr>\n</table>\n";
}

function hex2ascii($val)
{
    return (ord($val) > 31  && ord($val) < 128) ? str_replace(' ', '&nbsp;', htmlspecialchars($val)) : '.';
}
}
