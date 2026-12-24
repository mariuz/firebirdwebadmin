<?php
// File           udfs.inc.php / FirebirdWebAdmin
// Purpose        functions working with user defined functions, included from accessories.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


//
// return an array with the properties of the user defined functions
//
function get_udfs($order = 1, $dir = 'ASC')
{
    global $dbhandle;

    $order_int = in_array((int) $order, array(1, 2, 3), true) ? (int) $order : 1;
    $safe_dir = fb_sanitize_order_dir($dir);

    $sql = 'SELECT F.RDB$FUNCTION_NAME AS FNAME,'
                .' F.RDB$MODULE_NAME AS MODULE,'
                .' F.RDB$ENTRYPOINT AS EPOINT,'
                .' F.RDB$RETURN_ARGUMENT AS RPOS,'
                .' A.RDB$ARGUMENT_POSITION AS APOS,'
                .' A.RDB$FIELD_TYPE AS FTYPE,'
                .' A.RDB$FIELD_SUB_TYPE AS STYPE,'
                .' A.RDB$FIELD_SCALE AS SCALE,'
                .' A.RDB$FIELD_LENGTH AS FLENGTH,'
                .' A.RDB$FIELD_PRECISION AS PREC'
           .' FROM RDB$FUNCTIONS F'
     .' INNER JOIN RDB$FUNCTION_ARGUMENTS A'
             .' ON F.RDB$FUNCTION_NAME=A.RDB$FUNCTION_NAME'
          .' ORDER BY '.$order_int.' '.$safe_dir;
    $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $udfs = array();
    while ($obj = fbird_fetch_object($res)) {
        $fname = trim($obj->FNAME);
        $udfs[$fname]['module'] = trim($obj->MODULE);
        $udfs[$fname]['entrypoint'] = trim($obj->EPOINT);
        if ($obj->APOS == $obj->RPOS) {
            $udfs[$fname]['returns'] = get_datatype($obj->FTYPE, $obj->STYPE).get_datatye_size_string($obj->FTYPE, $obj->FLENGTH, $obj->PREC, $obj->SCALE);
        } else {
            $udfs[$fname]['params'][$obj->APOS] = get_datatype($obj->FTYPE, $obj->STYPE).get_datatye_size_string($obj->FTYPE, $obj->FLENGTH, $obj->PREC, $obj->SCALE);
        }
    }

    return $udfs;
}

//
// return the size string for an udf parameter
//
function get_datatye_size_string($type, $length, $prec, $scale)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::formatUdfTypeSize(
        (int) $type,
        $length !== null ? (int) $length : null,
        $prec !== null ? (int) $prec : null,
        $scale !== null ? (int) $scale : null
    );
}

//
// return the html displaying the user defined functions in a table
//
function get_udf_table($udfs, $order, $dir)
{
    global $acc_strings;

    $heads = array('Name', 'Module', 'EPoint', 'IParams', 'Returns');

    $html = "<table class=\"table table-bordered table-hover\">\n"
           ."  <tr align=\"left\">\n";

    foreach ($heads as $idx => $head) {
        if ($idx > 2) {
            $html .= '    <th class="detail">'.$acc_strings[$head]."</th>\n";
            continue;
        }
        $url = url_session($_SERVER['SCRIPT_NAME'].'?udforder=1&order='.($idx + 1));
        $title = $acc_strings[$head];
        if ($order == $idx + 1) {
            $title = $dir == 'ASC' ? '*&nbsp;'.$title : $title.'&nbsp;*';
        }

        $html .= '    <th class="detail"><a href="'.$url.'">'.$title."</a></th>\n";
    }

    $html .= "  </tr>\n";

    foreach ($udfs as $uname => $udf) {
        $parameters = isset($udf['params']) ? implode(', ', array_map('fb_escape_html', $udf['params'])) : '';
        $html .= "  <tr>\n"
                .'    <td class="detail">'.fb_escape_html($uname)."</td>\n"
                .'    <td class="detail">'.fb_escape_html($udf['module'])."</td>\n"
                .'    <td class="detail">'.fb_escape_html($udf['entrypoint'])."</td>\n"
                .'    <td class="detail">'.(!empty($parameters) ? $parameters : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.fb_escape_html($udf['returns'])."</td>\n"
                ."  </tr>\n";
    }

    $html .= "</table>\n";

    return $html;
}

//
// return the html for a udf selectlist
//
function get_udf_select($name, $sel = null, $empty = true, $tags = array())
{
    global $s_udfs;

    $unames = array_keys($s_udfs);
    sort($unames);
    $unames['-=ALL_DEFINED_UDFS=-'] = '-=ALL_DEFINED_UDFS=-';

    return get_selectlist($name, $unames, $sel, $empty, $tags);
}

//
// drop the user defined function $name off the database
//
function drop_udf($name)
{
    global $s_udfs, $dbhandle;
    global $fb_error, $lsql;

    $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    $sql = \FirebirdWebAdmin\Database\SchemaObjectDdl::dropUdf((string) $name, $dialect);
    if ($sql === null) {
        $fb_error = 'Invalid UDF name';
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
        unset($s_udfs[$name]);

        return true;
    }
}

//
// drop all user defined functions
//
function drop_all_udfs($udfs)
{
    foreach (array_keys($udfs) as $udf_name) {
        drop_udf($udf_name);
    }
}
