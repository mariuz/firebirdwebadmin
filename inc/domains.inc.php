<?php
// File           domains.inc.php / FirebirdWebAdmin
// Purpose        functions working with domains, included from accessories.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// get the properties of all defined domains
//
function get_domain_definitions($olddomains)
{
    global $dbhandle, $s_charsets;

    $sql = 'SELECT  F.RDB$FIELD_NAME AS DNAME,'
                  .' F.RDB$FIELD_TYPE AS FTYPE,'
                  .' F.RDB$FIELD_SUB_TYPE AS STYPE,'
                  .' F.RDB$FIELD_LENGTH AS FLEN,'
                  .' F.RDB$FIELD_PRECISION AS FPREC,'
                  .' F.RDB$FIELD_SCALE AS FSCALE,'
                  .' F.RDB$SEGMENT_LENGTH AS SEGLEN,'
                  .' F.RDB$CHARACTER_SET_ID AS CHARID,'
                  .' F.RDB$COLLATION_ID AS COLLID,'
                  .' F.RDB$NULL_FLAG AS NFLAG,'
                  .' F.RDB$DEFAULT_SOURCE AS DSOURCE,'
                  .' F.RDB$VALIDATION_SOURCE AS VSOURCE'
            .' FROM  RDB$FIELDS F '
           .' WHERE  (RDB$SYSTEM_FLAG=0 OR RDB$SYSTEM_FLAG IS NULL)'
             ." AND  RDB\$FIELD_NAME NOT STARTING WITH 'RDB\$'"
           .' ORDER  BY F.RDB$FIELD_NAME';
    $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $domains = array();
    while ($obj = fbird_fetch_object($res)) {
        $dname = trim($obj->DNAME);
        $stype = (isset($obj->STYPE)) ? $obj->STYPE : 0;
        $domains[$dname]['type'] = get_datatype($obj->FTYPE, $stype);

        if ($stype != 0) {
            $domains[$dname]['stype'] = $stype;
        }

        if ($domains[$dname]['type'] == 'VARCHAR' || $domains[$dname]['type'] == 'CHARACTER') {
            $domains[$dname]['size'] = $obj->FLEN;
        }

        if (isset($obj->CHARID)) {
            $domains[$dname]['charset'] = $s_charsets[$obj->CHARID]['name'];
        }

        $domains[$dname]['collate'] = (isset($obj->COLLID)  &&  $obj->COLLID != 0)
            ? $s_charsets[$obj->CHARID]['collations'][$obj->COLLID]
            : null;

        if ($domains[$dname]['type'] == 'DECIMAL' || $domains[$dname]['type'] == 'NUMERIC') {
            $domains[$dname]['prec'] = $obj->FPREC;
            $domains[$dname]['scale'] = -($obj->FSCALE);
        }

        if ($domains[$dname]['type'] == 'BLOB') {
            $domains[$dname]['segsize'] = $obj->SEGLEN;
        }

        $domains[$dname]['notnull'] = (isset($obj->NFLAG)  &&  !empty($obj->NFLAG)) ? true : false;

        $domains[$dname]['default'] = (isset($obj->DSOURCE)  &&  !empty($obj->DSOURCE))
            ? get_domain_default($dname)
            : '';

        $domains[$dname]['check'] = (isset($obj->VSOURCE)  &&  !empty($obj->VSOURCE))
            ? get_domain_check($dname)
            : '';

        $domains[$dname]['status'] = (isset($olddomains[$dname])) ? $olddomains[$dname]['status'] : 'close';
    }
    fbird_free_result($res);

    return $domains;
}

function get_domain_default($dname)
{
    return substr(get_blob_content('SELECT RDB$DEFAULT_SOURCE FROM RDB$FIELDS WHERE RDB$FIELD_NAME=?', array((string) $dname)), 8);
}

function get_domain_check($dname)
{
    return substr(get_blob_content('SELECT RDB$VALIDATION_SOURCE FROM RDB$FIELDS WHERE RDB$FIELD_NAME=?', array((string) $dname)), 6);
}

//
// create a domain from the values in $domdefs
//
function create_domain($domdefs)
{
    global $dbhandle, $lsql, $fb_error;

    $q_name = fb_quote_identifier($domdefs['name'] ?? '');
    $dtype = build_datatype($domdefs, 'domain');
    if ($q_name === false || $dtype === '') {
        $fb_error = 'Invalid domain definition';
        return false;
    }

    $check_str = '';
    if (!empty($domdefs['check'])) {
        $check_str = stristr($domdefs['check'], 'VALUE') === null  &&  stristr($domdefs['check'], 'NOT') === false
            ? ' CHECK (VALUE '.$domdefs['check'].')'
            : ' CHECK ('.$domdefs['check'].')';
    }

    $collate_str = '';
    if (!empty($domdefs['collate']) && fb_is_valid_identifier($domdefs['collate'])) {
        $collate_str = ' COLLATE '.$domdefs['collate'];
    }

    $lsql = 'CREATE DOMAIN '.$q_name.' AS '.$dtype
          .($domdefs['default'] != '' ? ' DEFAULT '.$domdefs['default'] : '')
          .($domdefs['notnull'] == 'yes' ? ' NOT NULL' : '')
          .$check_str
          .$collate_str;
    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }
    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();

        return false;
    }

    return true;
}

//
// drop the domain $name off the database
//
function drop_domain($name)
{
    global $s_domains, $dbhandle, $fb_error;

    $quoted = fb_quote_identifier($name);
    if ($quoted === false) {
        $fb_error = 'Invalid domain name';
        return;
    }

    $lsql = 'DROP DOMAIN '.$quoted;
    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }
    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();
    } else {
        unset($s_domains[$name]);
    }
}

//
// execute sql to modify a domain
//
function modify_domain($olddef, $domdef)
{
    global $dbhandle, $fb_error;

    $q_old = fb_quote_identifier($olddef['name'] ?? '');
    $q_new = fb_quote_identifier($domdef['name'] ?? '');
    if ($q_old === false || $q_new === false) {
        $fb_error = 'Invalid domain name';
        return false;
    }

    $lsql = array();

    if ($domdef['name'] != $olddef['name']) {
        $lsql[] = 'ALTER DOMAIN '.$q_old.' TO '.$q_new;
    }

    if (datatype_is_modified($olddef, $domdef)) {
        $dtype = build_datatype($domdef);
        if ($dtype === '') {
            $fb_error = 'Invalid domain datatype';
            return false;
        }
        $lsql[] = 'ALTER DOMAIN '.$q_new.' TYPE '.$dtype;
    }

    if (isset($olddef['default'])  &&  $olddef['default'] != ''  &&  $domdef['default'] == '') {
        $lsql[] = 'ALTER DOMAIN '.$q_new.' DROP DEFAULT';
    }

    if (isset($olddef['default'])
    &&  $domdef['default'] != ''  &&  $olddef['default'] != $domdef['default']) {
        $lsql[] = 'ALTER DOMAIN '.$q_new.' SET DEFAULT '.$domdef['default'];
    }

    if ((isset($olddef['check'])  && !empty($olddef['check']))
    &&  (empty($domdef['check'])  ||  $olddef['check'] != $domdef['check'])) {
        $lsql[] = 'ALTER DOMAIN '.$q_new.' DROP CONSTRAINT';
    }

    if (isset($olddef['check'])  &&  $olddef['check'] != $domdef['check']) {
        $lsql[] = 'ALTER DOMAIN '.$q_new.' ADD CHECK '.$domdef['check'];
    }

    foreach ($lsql as $sql) {
        if (DEBUG) {
            add_debug($sql, __FILE__, __LINE__);
        }
        if (!@fbird_query($dbhandle, $sql)) {
            $fb_error = fbird_errmsg()."<br>\n>";

            return false;
        }
    }

    return true;
}

//
// return the html displaying the domain details in a table
//
function get_domain_table($domains)
{
    global $acc_strings, $tb_strings;

    $html = "<table class=\"table table-bordered table-hover\">\n"
           ."  <tr align=\"left\">\n"
           .'    <th class="detail">'.$acc_strings['Name']."</th>\n"
           .'    <th class="detail">'.$acc_strings['Type']."</a></th>\n"
           .'    <th class="detail">'.$acc_strings['Charset']."</th>\n"
           .'    <th class="detail">'.$acc_strings['Collate']."</th>\n"
           .'    <th class="detail">'.$acc_strings['Subtype']."</th>\n"
           .'    <th class="detail">'.$acc_strings['SegSiShort']."</th>\n"
           .'    <th class="detail">'.$tb_strings['NotNull']."</th>\n"
           .'    <th class="detail">'.$tb_strings['Default']."</th>\n"
           .'    <th class="detail">'.$tb_strings['Check']."</th>\n"
           ."  </tr>\n";

    foreach ($domains as $dname => $domain) {
        $type_str = htmlspecialchars((string) get_type_string($domain), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $char_str = isset($domain['charset'])  &&  !empty($domain['charset'])  ? htmlspecialchars((string) $domain['charset'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')  : '&nbsp;';
        $coll_str = isset($domain['collate'])  &&  !empty($domain['collate'])  ? htmlspecialchars((string) $domain['collate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')  : '&nbsp;';
        $stype_str = isset($domain['stype'])  &&  !empty($domain['stype'])    ? htmlspecialchars((string) $domain['stype'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')    : '&nbsp;';
        $segs_str = isset($domain['segsize'])  &&  !empty($domain['segsize'])  ? htmlspecialchars((string) $domain['segsize'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')  : '&nbsp;';
        $null_str = $domain['notnull'] === true ? $acc_strings['Yes'] : '&nbsp;';
        $def_str = $domain['default'] !== '' ? fb_escape_html($domain['default'])  : '&nbsp;';
        $chk_str = !empty($domain['check'])   ? fb_escape_html($domain['check'])    : '&nbsp;';

        $html .= "  <tr>\n"
                .'    <td class="detail">'.htmlspecialchars((string) $dname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</td>\n"
                .'    <td class="detail">'.$type_str."</td>\n"
                .'    <td class="detail">'.$char_str."</td>\n"
                .'    <td class="detail">'.$coll_str."</td>\n"
                .'    <td class="detail" align="right">'.$stype_str."</td>\n"
                .'    <td class="detail" align="right">'.$segs_str."</td>\n"
                .'    <td class="detail" align="center">'.$null_str."</td>\n"
                .'    <td class="detail">'.$def_str."</td>\n"
                .'    <td class="detail">'.$chk_str."</td>\n"
                ."  </tr>\n";
    }

    $html .= "</table>\n";

    return $html;
}

//
// return the html for the constraint elements of a domain definition form
//
function get_domain_constraint($domdefs, $notnull = true)
{
    global $tb_strings;

    $nn_checkbox = $notnull == true
        ?  '      <b>'.$tb_strings['NotNull']."</b><br>\n"
          .'      <input type="checkbox" name="cd_def_notnull" value ="yes"'.($domdefs['notnull'] == 'yes' ? ' checked' : '').'>'."\n"
        :  '      &nbsp;';

    return "  <tr>\n"
          ."    <td colspan=\"3\">\n"
          .'      <b>'.$tb_strings['Default']."</b><br>\n"
          .'      <input type="text" class="form-control" size="45" maxlength="256" name="cd_def_default" value ="'.htmlspecialchars((string) $domdefs['default'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."\">\n"
          ."    </td>\n"
          ."    <td colspan=\"5\">\n"
          .'      <b>'.$tb_strings['Check']."</b><br>\n"
          .'      <input type="text" class="form-control" size="55" maxlength="256" name="cd_def_check" value ="'.htmlspecialchars((string) $domdefs['check'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."\">\n"
          ."    </td>\n"
          ."    <td align=\"center\">\n"
          .$nn_checkbox
          ."    </td>\n"
          ."  </tr>\n";
}
