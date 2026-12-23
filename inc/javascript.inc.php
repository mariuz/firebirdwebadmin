<?php
// File           javascript.inc.php / FirebirdWebAdmin
// Purpose        inline JavaScript functions
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


// checkColConstraint() is now provided by static js/miscellaneous.js.
function js_checkColConstraint()
{
    return '';
}

//
// return a string with a javascript to give the focus to $field in $form
// (because ns4.7 fails on js inside of a table, this is written to
//  a string $js_stack, which is printed out in script_end.inc.php)
//
function js_giveFocus($form, $field)
{
    return \FirebirdWebAdmin\View\JsBuilder::giveFocus((string) $form, (string) $field);
}

//
// set width and height of the window
//
function js_window_resize($width, $height)
{
    return \FirebirdWebAdmin\View\JsBuilder::windowResize((int) $width, (int) $height);
}

//
// builds a javascript array with the collation definitions
// and a function to restrict the collation selectlist according to the selected charset
//
// Parameter: charsets   charset definitions, $_SESSION['s_charsets']
//
//            source     charsets selectlist object
//            target     collations selectlist object
//
function js_collations($charsets)
{
    static $done = false;

    if ($done == true) {
        return '';
    }

    $coll_map = array();
    foreach ($charsets as $cs) {
        $coll_map[$cs['name']] = array_values($cs['collations']);
    }
    $j_colls = json_encode($coll_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $js = '<script type="text/javascript"'.csp_nonce_attr().">\n"
          ."    var collations = $j_colls;\n";

    $js .= <<<EOT
    function adjustCollation(source, target) {
        if (!source || !target) return;
        var i, charset;
        for (i = 0; i < source.length; i++) {
            if (source.options[i].selected === true) {
                charset = source.options[i].value;
            }
        }
        var cnt = target.options.length;
        for (i = 0; i < cnt; i++) {
            target.options[0] = null;
        }
        target.options[0] = new Option("", "");
        if (charset && Array.isArray(collations[charset])) {
            for (i = 0; i < collations[charset].length; i++) {
                target.options[i + 1] = new Option(collations[charset][i], collations[charset][i]);
            }
        }
    }
</script>

EOT;

    $done = true;

    return $js;
}

//
// return the URL of the server-script for the XMLHttpRequests
//
function xml_http_request_server_url()
{
    return './inc/xml_http_request_server.php';
}

// Static RPC helper functions are consolidated in js/miscellaneous.js;
// keep thin compatibility wrappers returning empty strings for legacy callers.
function js_request_column_config_form()
{
    return '';
}

function js_request_close_panel()
{
    return '';
}

function js_request_details()
{
    return '';
}

function js_request_fk()
{
    return '';
}

function js_request_filter_fields()
{
    return '';
}

function js_request_table_columns()
{
    return '';
}

function js_request_sql_buffer()
{
    return '';
}

function js_data_export()
{
    return '';
}

function js_request_comment_area()
{
    return '';
}

//
// return inline javascript as a string
//
function js_javascript($js)
{
    return \FirebirdWebAdmin\View\JsBuilder::inlineScript((string) $js);
}

function js_javascript_variable($type, $name, $value)
{
    return \FirebirdWebAdmin\View\JsBuilder::jsVariable((string) $type, (string) $name, $value);
}

function js_global_variables()
{
    $sessionName = session_name();

    return \FirebirdWebAdmin\View\JsBuilder::globalVariables(
        is_string($sessionName) ? $sessionName : '',
        xml_http_request_server_url(),
        (string) ($GLOBALS['charset'] ?? 'UTF-8')
    );
}
