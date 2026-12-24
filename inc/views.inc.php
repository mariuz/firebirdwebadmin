<?php
// File           views.inc.php / FirebirdWebAdmin
// Purpose        functions working with views, included from accessories.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// create a view from the values in viewdefs array
//
function create_view($viewdefs)
{
    global $dbhandle;
    global $fb_error, $lsql;

    $lsql = \FirebirdWebAdmin\Database\SchemaObjectDdl::buildCreateView(
        (string) ($viewdefs['source'] ?? ''),
        ($viewdefs['check'] ?? '') === 'yes'
    );

    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }

    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();
    }

    return (empty($fb_error)) ? get_viewname($viewdefs['source']) : false;
}

//
// drop the view $name off the database
//
function drop_view($name)
{
    global $dbhandle, $s_tables;
    global $fb_error, $lsql;

    $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    $sql = \FirebirdWebAdmin\Database\SchemaObjectDdl::dropView((string) $name, $dialect);
    if ($sql === null) {
        $fb_error = 'Invalid view name';
        return false;
    }

    $lsql = $sql;
    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }
    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();

        return false;
    } else {
        unset($s_tables[$name]);

        return true;
    }
}

//
// return the html for the form elements to create or alter a view
//
function view_definition($title, $viewdefs)
{
    global $acc_strings, $s_cust;

    $safe_title = htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_source = fb_escape_html($viewdefs['source']);
    $rows = (int) ($s_cust['textarea']['rows'] ?? 10);
    $cols = (int) ($s_cust['textarea']['cols'] ?? 60);
    $checked = (($viewdefs['check'] ?? '') == 'yes') ? ' checked' : '';

    return <<<EOT
<table class="table table-hover">
  <tr>
    <th align="left">$safe_title</th>
  </tr>
  <tr>
    <td>
      <b>{$acc_strings['Source']}</b><br>
      <textarea name="def_view_source" rows="{$rows}" cols="{$cols}" wrap="virtual">{$safe_source}</textarea>
    </td>
  </tr>
  <tr>
    <td>
      <input type="checkbox" name="def_view_check" value="yes"{$checked}>{$acc_strings['CheckOpt']}
    </td>
  </tr>
</table>

EOT;
}

//
// find the name of a view in its source code
//
function get_viewname($viewsource)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::extractViewName((string) $viewsource);
}

//
// deliver the html for an opened view on the views panel
//
function get_opened_view($name, $title, $url)
{
    global $dbhandle, $s_fields, $tb_strings, $acc_strings, $ptitle_strings;

    $source = get_view_source($name);
    $link_attrs = render_link_attrs($url);
    $safe_title = htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $icon_up = fbwa_icon('chevron-up', $ptitle_strings['Close']);

    $html = <<<EOT
        <nobr>
          <a {$link_attrs} class="dtitle">{$icon_up} $safe_title</a>
        </nobr>
        <nobr>
        <table class="table">
          <tr>
            <td width="26">
            </td>
            <td valign="top">
              <table class="table table-bordered table-hover">
EOT;

    $cols = array('Name', 'Type', 'Length', 'Prec', 'Scale', 'Charset', 'Collate');
    $html .= "              <tr align=\"left\">\n";
    foreach ($cols as $idx) {
        $html .= '                <th class="detail"><nobr>'.$tb_strings[$idx]."</nobr></th>\n";
    }
    $html .= "              </tr>\n";

    foreach ($s_fields[$name] as $field) {
        $safe_fname = htmlspecialchars((string) ($field['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safe_ftype = htmlspecialchars((string) ($field['type'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $size_str = ($field['type'] == 'VARCHAR' || $field['type'] == 'CHARACTER') ? htmlspecialchars((string) ($field['size'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '&nbsp;';
        $prec_str = (isset($field['prec'])) ? htmlspecialchars((string) $field['prec'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '&nbsp;';
        $scale_str = (isset($field['scale'])) ? htmlspecialchars((string) $field['scale'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '&nbsp;';
        $char_str = (isset($field['charset'])) ? htmlspecialchars((string) $field['charset'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '&nbsp;';
        $coll_str = (isset($field['collate'])) ? htmlspecialchars((string) $field['collate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '&nbsp;';

        $html .= "              <tr>
                <td class=\"detail\">{$safe_fname}</td>
	        <td class=\"detail\">{$safe_ftype}</td>
	        <td align=\"right\" class=\"detail\">$size_str</td>
	        <td align=\"right\" class=\"detail\">$prec_str</td>
	        <td align=\"right\" class=\"detail\">$scale_str</td>
    	        <td class=\"detail\">$char_str</td>
                <td class=\"detail\">$coll_str</td>
              </tr>\n";
    }
    $html .= "            </table>\n          </td>\n";

    $html .= "         <td>&nbsp;</td>\n"
        ."          <td valign=\"top\">\n"
        ."            <table >\n"
        ."              <tr align=\"left\">\n"
        .'                <th class="detail">'.$acc_strings['Source']."</th>\n"
        ."              </tr>\n"
        ."              <tr>\n"
        .'                <td class="detail"><pre>'.fb_escape_html($source)."</pre></td>\n"
        ."              </tr>\n"
        ."            </table>\n"
        ."          </td>\n"
        ."        </tr>\n"
        ."      </table>\n"
        ."    </nobr>\n";

    return $html;
}

//
// return the sourcecode of the definition for $view
//
function get_view_source($name)
{
    global $dbhandle;

    $vsource = '';
    $sql = 'SELECT R.RDB$VIEW_SOURCE VSOURCE'
        .' FROM RDB$RELATIONS R'
        .' WHERE R.RDB$RELATION_NAME=?';
    $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($query, (string) $name) or fb_error(__FILE__, __LINE__, $sql);
    $obj = fbird_fetch_object($res);

    if (is_object($obj)) {
        $bid = fbird_blob_open($dbhandle, $obj->VSOURCE);
        $arr = fbird_blob_info($dbhandle, $obj->VSOURCE);
        // $arr[0] holds the blob length
        $vsource = (!empty($arr[0]) && $arr[0] > 0) ? trim((string) fbird_blob_get($bid, (int) $arr[0])) : '';
        fbird_blob_close($bid);
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return $vsource;
}

//
// mark all views as opened or closed in $s_tables
//
function toggle_all_views($tables, $status)
{
    foreach (array_keys($tables) as $name) {
        if ($tables[$name]['is_view']) {
            $tables[$name]['status'] = $status;
        }
    }

    return $tables;
}
