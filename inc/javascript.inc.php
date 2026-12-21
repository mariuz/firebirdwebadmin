<?php
// File           javascript.inc.php / FirebirdWebAdmin
// Purpose        inline JavaScript functions
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


//
// print a JavaScript function that checks the settings for 'Not Null',
// 'Unique' and 'Primary' in a col_def_defination field
//
// -> only one of 'Unique' and 'Primary' can be selected
// -> if 'Unique' or 'Primary' is selected, autoselect 'Not Null'
//
// opt   : name of the selected checkbox
// index : index of the col_def_definition
// form  : form object
//
function js_checkColConstraint()
{
    static $done = false;

    if ($done == true) {
        return '';
    }

    $nonce = csp_nonce_attr();
    echo <<<EOT
<script type="text/javascript"{$nonce}>
function checkColConstraint(form, opt, index) {
    if (!form || !form.elements) {
        return;
    }
    var uniqueEl = form.elements["cd_def_unique" + index];
    var primaryEl = form.elements["cd_def_primary" + index];
    var notnullEl = form.elements["cd_def_notnull" + index];
    if (!uniqueEl || !primaryEl || !notnullEl) {
        return;
    }

    if (uniqueEl.checked || primaryEl.checked) {
        notnullEl.checked = true;
    }

    if ("cd_def_unique" + index === opt) {
        uniqueEl.checked = (!primaryEl.checked && uniqueEl.checked);
    }

    if ("cd_def_primary" + index === opt) {
        primaryEl.checked = (!uniqueEl.checked && primaryEl.checked);
    }
}
</script>

EOT;

    $done = true;
}

//
// return a string with a javascript to give the focus to $field in $form
// (because ns4.7 fails on js inside of a table, this is written to
//  a string $js_stack, which is printed out in script_end.inc.php)
//
function js_giveFocus($form, $field)
{
    $j_form = json_encode((string) $form, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    $j_field = json_encode((string) $field, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    $js = '<script type="text/javascript"'.csp_nonce_attr().">\n";
    $js .= "    if (document.forms[$j_form] && document.forms[$j_form].elements[$j_field]) {\n";
    $js .= "        document.forms[$j_form].elements[$j_field].focus();\n";
    $js .= "    }\n";
    $js .= "</script>\n";

    return $js;
}

//
// set width and height of the window
//
function js_window_resize($width, $height)
{
    $js = '<script type="text/javascript"'.csp_nonce_attr().">\n"
           .'   window.resizeTo('.(int) $width.', '.(int) $height.");\n"
          ."</script>\n";

    return $js;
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

//
// request and display the form for a column configuration from the dt_enter- or dt_edit-panel
//
function js_request_column_config_form()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestColumnConfigForm(fk_table, table, column, divId) {
        doRequest("column_config_form", [fk_table, table, column], "setInnerHtml", [divId]);
    }
    </script>

EOT;

    return $js;
}

//
// function to request and display a closed panel
//
function js_request_close_panel()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestClosedPanel(idx, active) {
        doRequest("closed_panel", [idx, active], "setInnerHtml", ["p" + idx]);
    }
    </script>

EOT;

    return $js;
}

//
// functions to request, display and hide the details for a database object
//
function js_request_details()
{
    static $done = false;

    if ($done == true) {
        return '';
    }

    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestDetail(type, name, title) {
        doRequest("detail_view", [type, name, title], "setInnerHtml", [detailPrefix(type) + '_' + name]);
    }
    function closeDetail(type, id, name, title) {
        doRequest("detail_close", [type, name, title], "setInnerHtml", [id]);
    }
    </script>

EOT;

    $done = true;

    return $js;
}

//
// functions to request the values for a foreign key on the tb_watch panel
//
function js_request_fk()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestFKValues(table, column, value) {
        doRequest("fk_values", [table, column, value], "setInnerHtml", ["fk"]);
    }
    </script>

EOT;

    return $js;
}

//
// functions used for the system table filters
//
function js_request_filter_fields()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function getFilterFields(table) {
        doRequest("systable_filter_fields", [table], "setInnerHtml", ["systable_field"]);
    }
    function getFilterValues(table, field) {
        doRequest("systable_filter_values", [table, field], "setInnerHtml", ["systable_value"]);
    }
    </script>

EOT;

    return $js;
}

//
// request a selectlist filled with the columns of a table
//
function js_request_table_columns()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestTableColumns(table, id, restriction) {
        doRequest("table_columns_selectlist", [table, id, restriction], "setInnerHtml", [id]);
    }
    </script>

EOT;

    return $js;
}

//
// functions to get the content of a sql buffer and to put it into the textarea on the sql-enter panel
//
function js_request_sql_buffer()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestSqlBuffer(idx) {
        doRequest("sql_buffer", [idx], "putSqlBuffer", [idx]);
    }

    function putSqlBuffer(sql, idx) {
        var el = document.getElementById("sql_script");
        if (el) {
            el.value = sql;
        }
        if (window.editor) {
            window.editor.setValue(sql);
            window.editor.save();
        }
    }
    </script>

EOT;

    return $js;
}

//
// functions used for the export-options form
//
function js_data_export()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function replaceExportFormatOptions(format) {
        doRequest("data_export_format_options", [format], "setInnerHtml", ["dt_export_format_options"]);

        hide("dt_export_iframe");

        var ele = document.getElementById("dt_export_target_filename");
        if (ele) {
            var filename = ele.value;
            if (filename.lastIndexOf(".") + 4 === filename.length) {
                ele.value = filename.substring(0, filename.lastIndexOf(".") + 1) + format;
            }
        }
    }

    function setExportTarget(target) {
        doRequest("set_export_target", [target], "", []);
    }

    function setExportSource(source) {
        doRequest("set_export_source", [source], "", []);

        hide("dt_export_iframe");

        if (source === 'table') {
            hide("dt_export_source_dbtables_span");
            hide("dt_export_query_div");
            display("dt_export_source_table_span");
        }
        else if (source === 'db') {
            hide("dt_export_source_table_span");
            hide("dt_export_query_div");
            display("dt_export_source_dbtables_span");
        }
        else if (source === "query") {
            hide("dt_export_source_table_span");
            hide("dt_export_source_dbtables_span");
            display("dt_export_query_div");
        }
    }
    </script>

EOT;

    return $js;
}

//
// request a textarea for editing the comment for a table, sp, trigger, view, ...
//
function js_request_comment_area()
{
    $nonce = csp_nonce_attr();

    $js = <<<EOT
    <script type="text/javascript"{$nonce}>
    function requestCommentArea(type, name) {
        doRequest("comment_area", [type, name], "setInnerHtml", [detailPrefix(type) + 'c_' + name]);
    }
    </script>

EOT;

    return $js;
}

//
// return inline javascript as a string
//
function js_javascript($js)
{
    return '<script type="text/javascript"'.csp_nonce_attr().'>'.$js."</script>\n";
}

function js_javascript_file($file)
{
    return '<script src="'.htmlspecialchars((string) $file, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."\" type=\"text/javascript\"></script>\n";
}

function js_javascript_variable($type, $name, $value)
{
    switch ($type) {
    case 'string':
        $value_str = json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        break;
    default:
        $value_str = "''";
    }

    return 'var '.$name.'='.$value_str.";\n";
}

function js_global_variables()
{
    return '<script type="text/javascript"'.csp_nonce_attr().">\n"
         .js_javascript_variable('string', 'php_session_name', session_name())
         .js_javascript_variable('string', 'php_xml_http_request_server_url', xml_http_request_server_url())
         .js_javascript_variable('string', 'php_charset', $GLOBALS['charset'])
         .js_javascript_variable('string', 'php_csrf_token', csrf_token())
         ."</script>\n";
}
