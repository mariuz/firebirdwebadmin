<?php
// File           procedures.inc.php / FirebirdWebAdmin
// Purpose        functions working with stored procedures, included from accessories.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001,2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// create a stored procedure from the values in the procedure form
//
function create_procedure($proceduredefs)
{
    global $s_login, $isql, $binary_output, $binary_error;

    $isql = \FirebirdWebAdmin\Database\SchemaObjectDdl::buildProcedureScript((string) ($proceduredefs['source'] ?? ''));
    if ($isql === '') {
        return false;
    }

    if (DEBUG) {
        add_debug('isql', __FILE__, __LINE__);
    }

    // this must be done by isql because 'create procedure' is not supported from within php
    list($binary_output, $binary_error) = isql_execute($isql, $s_login['user'], $s_login['password'], $s_login['database'], $s_login['host']);

    return ($binary_error != ''  ||  count($binary_output) > 0) ? false : true;
}

//
// drop the named stored procedure
//
function drop_procedure($name)
{
    global $dbhandle, $fb_error, $s_procedures;

    $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    $lsql = \FirebirdWebAdmin\Database\SchemaObjectDdl::dropProcedure((string) $name, $dialect);
    if ($lsql === null) {
        $fb_error = 'Invalid procedure name';
        return;
    }

    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();
    } else {
        unset($s_procedures[$name]);
    }
}

//
// return an array with the properties of the defined procedures
//
function get_procedures($oldprocedures)
{
    global $dbhandle;

    $sql = 'SELECT P.RDB$PROCEDURE_NAME PNAME,'
                .' RDB$OWNER_NAME OWNER'
           .' FROM RDB$PROCEDURES P'
         .'  WHERE P.RDB$SYSTEM_FLAG IS NULL'
             .' OR P.RDB$SYSTEM_FLAG=0'
          .' ORDER BY RDB$PROCEDURE_NAME';
    $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $procs = array();
    while ($obj = fbird_fetch_object($res)) {
        $pname = trim($obj->PNAME);

        $in = $out = array();
        $status = 'close';
        $source = '';
        if (isset($oldprocedures[$pname])  &&  $oldprocedures[$pname]['status'] == 'open') {
            $source = get_procedure_source($pname);
            list($in, $out) = get_procedure_parameters($pname);
            $status = 'open';
        }

        $procs[trim($obj->PNAME)] = array('name' => trim($obj->PNAME),
                                          'owner' => trim($obj->OWNER),
                                          'source' => $source,
                                          'in' => $in,
                                          'out' => $out,
                                          'status' => $status, );
    }
    fbird_free_result($res);

    return $procs;
}

//
// return the sourcecode of the stored procedure $name
//
function get_procedure_source($name)
{
    global $dbhandle;

    $psource = '';
    $sql = 'SELECT P.RDB$PROCEDURE_SOURCE PSOURCE'
           .' FROM RDB$PROCEDURES P'
          .' WHERE P.RDB$PROCEDURE_NAME=?';
    $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($query, (string) $name) or fb_error(__FILE__, __LINE__, $sql);
    $obj = fbird_fetch_object($res);

    if (is_object($obj)) {
        $bid = fbird_blob_open($dbhandle, $obj->PSOURCE);
        $arr = fbird_blob_info($dbhandle, $obj->PSOURCE);
        // $arr[0] holds the blob length
        $psource = (!empty($arr[0]) && $arr[0] > 0) ? trim((string) fbird_blob_get($bid, (int) $arr[0])) : '';
        fbird_blob_close($bid);
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return $psource;
}

//
// return the input- and result-parameters of the stored procedure $name
//
// Result: array containing two arrays with the datatype properties of
//               the stored procedures parameters and return values
function get_procedure_parameters($name)
{
    global $dbhandle, $s_charsets;

    $sql = 'SELECT P.RDB$PARAMETER_NAME PNAME,'
                .' P.RDB$PARAMETER_TYPE PTYPE,'
                .' F.RDB$FIELD_NAME AS DNAME,'
                .' F.RDB$FIELD_TYPE AS FTYPE,'
                .' F.RDB$FIELD_SUB_TYPE AS STYPE,'
                .' F.RDB$FIELD_LENGTH AS FLEN,'
                .' F.RDB$FIELD_PRECISION AS FPREC,'
                .' F.RDB$FIELD_SCALE AS FSCALE,'
                .' F.RDB$SEGMENT_LENGTH AS SEGLEN,'
                .' F.RDB$CHARACTER_SET_ID AS CHARID,'
                .' F.RDB$COLLATION_ID AS COLLID'
           .' FROM RDB$PROCEDURE_PARAMETERS P'
          .' INNER JOIN RDB$FIELDS F ON P.RDB$FIELD_SOURCE=F.RDB$FIELD_NAME'
          .' WHERE P.RDB$PROCEDURE_NAME=?';

    $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($query, (string) $name) or fb_error(__FILE__, __LINE__, $sql);
    $in = $out = array();
    while ($obj = fbird_fetch_object($res)) {
        $ptype = ($obj->PTYPE == 0) ? 'in' : 'out';

        $stype = (isset($obj->STYPE)) ? $obj->STYPE : null;
        $type = get_datatype($obj->FTYPE, $stype);

        if (in_array($type, array('DECIMAL', 'NUMERIC'))) {
            $prec = $obj->FPREC;
            $scale = -$obj->FSCALE;
            $stype = null;
        } else {
            $prec = $scale = null;
        }

        ${$ptype}[] = array('name' => trim($obj->PNAME),
                          'type' => $type,
                          'stype' => $stype,
                          'size' => (in_array($type, array('VARCHAR', 'CHARACTER'))) ? $obj->FLEN : null,
                          'charset' => (isset($obj->CHARID)) ? $s_charsets[$obj->CHARID]['name'] : null,
                          'collate' => (isset($obj->COLLID)  &&  $obj->COLLID != 0)
                                            ? $s_charsets[$obj->CHARID]['collations'][$obj->COLLID] : null,
                          'prec' => $prec,
                          'scale' => $scale,
                          'segsize' => ($type == 'BLOB') ? $obj->SEGLEN : null, );
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return array($in, $out);
}

//
// find the name of a procedure in its source code
//
function get_procedure_name($source)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::extractProcedureName((string) $source);
}

//
// returns the html for a table displaying the stored procedures parameters or result values
//
// Parameters:  array typedefs   one of the arrays returned by get_procedure_parameters()
//
function procedure_parameters($typedefs)
{
    global $acc_strings;

    $str = "<table class=\"table table-bordered\">\n"
          .'  <tr align="left">'
          .'    <th class="detail">'.$acc_strings['Name']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Type']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Size']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Charset']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Collate']."</th>\n"
          .'    <th class="detail">'.$acc_strings['PrecShort']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Scale']."</th>\n"
          .'    <th class="detail">'.$acc_strings['Subtype']."</th>\n"
          .'    <th class="detail">'.$acc_strings['SegSiShort']."</th>\n"
         ."  </tr>\n";

    foreach ($typedefs as $def) {
        $esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $str .=  "  <tr>\n"
                .'    <td class="detail">'.$esc($def['name'] ?? '')."</td>\n"
                .'    <td class="detail">'.$esc($def['type'] ?? '')."</td>\n"
                .'    <td class="detail">'.((isset($def['size'])) ? $esc($def['size']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['charset'])) ? $esc($def['charset']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['collate'])) ? $esc($def['collate']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['prec'])) ? $esc($def['prec']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['scale'])) ? $esc($def['scale']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['stype'])) ? $esc($def['stype']) : '&nbsp;')."</td>\n"
                .'    <td class="detail">'.((isset($def['segsize'])) ? $esc($def['segsize']) : '&nbsp;')."</td>\n"
                ."  </tr>\n";
    }

    $str .= "</table>\n";

    return $str;
}

//
// output a html-table with a form to define/modify a stored procedure
//
// Parameters:  $title      headline-string for the table
//              $source     procedure SQL source
//
function get_procedure_definition($title, $source)
{
    global $acc_strings, $s_cust;

    $rows = (int) ($s_cust['textarea']['rows'] ?? 10);
    $cols = (int) ($s_cust['textarea']['cols'] ?? 60);

    $safe_title = htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_source = htmlspecialchars((string) $source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $html = <<<EOT
<table class="table table-bordered">
  <tr>
    <th align="left">$safe_title</th>
  </tr>
  <tr>
    <td>
        <b>{$acc_strings['Source']}</b><br>
      <textarea class="form-control" name="def_proc_source" rows="$rows" cols="$cols" wrap="virtual">$safe_source</textarea>
    </td>
  </tr>
</table>

EOT;

    return $html;
}

//
// deliver the html for an opened view on the views panel
//
function get_opened_procedure($name, $procedure, $url)
{
    global $dbhandle, $tb_strings, $acc_strings, $ptitle_strings;

    $in = $out = '';
    $in_start = $out_start = $src_start = '';
    $rowspan = 1;
    if (count($procedure['in']) > 0) {
        $in = procedure_parameters($procedure['in']);
        $out_start = $src_start = "<tr>\n";
        ++$rowspan;
    }
    if (count($procedure['out']) > 0) {
        $out = procedure_parameters($procedure['out']);
        $src_start = "<tr>\n";
        ++$rowspan;
    }

    $link_attrs = render_link_attrs($url);
    $safe_name = htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $icon_up = fbwa_icon('chevron-up', $ptitle_strings['Close']);
    $html = <<<EOT
        <nobr>
          <a {$link_attrs} class="dtitle">{$icon_up} $safe_name</a>
        </nobr>
        <table>
          <tr>
            <td width="26" rowspan="$rowspan">
            </td>

EOT;

    if (!empty($in)) {
        $html .= <<<EOT
          <td>
            <table class="table table-bordered">
              <tr>
                <th align="left">{$acc_strings['Param']}</th>
              </tr>
              <tr>
	        <td valign="top">$in</td>
              </tr>
            </table>
          </td>
       </tr>

EOT;
    }

    if (!empty($out)) {
        $html .= <<<EOT
        $out_start
          <td>
            <table class="table table-bordered">
              <tr>
                <th align="left">{$acc_strings['Return']}</th>
              </tr>
              <tr>
	        <td valign="top">$out</td>
              </tr>
            </table>
          </td>
        </tr>

EOT;
    }

    $safe_source = fb_escape_html($procedure['source']);
    $html .= <<<EOT
        $src_start
          <td>
            <table>
              <tr>
                <th align="left">{$acc_strings['Source']}</th>
              </tr>
              <tr>
	        <td valign="top"><pre>{$safe_source}</pre></td>
              </tr>
            </table>
          </td>
        </tr>
        </table>

EOT;

    return $html;
}

//
// mark all procedures as opened or closed in $s_procedures
//
function toggle_all_procedures($procedures, $status)
{
    foreach (array_keys($procedures) as $name) {
        $procedures[$name]['status'] = $status;

        if ($status == 'open'  &&  empty($procedures[$name]['source'])) {
            $procedures[$name]['source'] = get_procedure_source($name);
            list($in, $out) = get_procedure_parameters($name);
            $procedures[$name]['in'] = $in;
            $procedures[$name]['out'] = $out;
        }
    }

    return $procedures;
}

//
// build the source code for modifying the sp described in $procedure
//
function procedure_modify_source($procedure)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::buildModifyProcedureSource(
        is_array($procedure) ? $procedure : array()
    );
}

function procedure_parameter_list($in)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::formatProcedureInputParams(
        is_array($in) ? array_values($in) : array()
    );
}

function procedure_return_list($out)
{
    return \FirebirdWebAdmin\Database\SchemaObjectDdl::formatProcedureReturnParams(
        is_array($out) ? array_values($out) : array()
    );
}
