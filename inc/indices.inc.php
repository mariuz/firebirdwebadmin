<?php
// File           indices.inc.php / FirebirdWebAdmin
// Purpose        functions working with indices, included from accessories.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

//
// create an index from the values in the index form
//
function create_index()
{
    global $dbhandle, $indices, $fb_error, $lsql;

    $dir = fb_sanitize_order_dir($_POST['def_index_dir'] ?? 'ASC');
    $quoted_name = fb_quote_identifier(trim((string) ($_POST['def_index_name'] ?? '')));
    $table = trim((string) ($_POST['def_index_table'] ?? ''));
    if ($quoted_name === false || !fb_validate_table_name($table)) {
        $fb_error = 'Invalid index or table name';
        return false;
    }
    $quoted_table = fb_quote_identifier($table);

    $valid_cols = table_columns($table);
    $raw_segs = array_map('trim', explode(',', (string) ($_POST['def_index_segs'] ?? '')));
    $quoted_segs = array();
    foreach ($raw_segs as $seg) {
        if ($seg === '' || (!empty($valid_cols) && !in_array($seg, $valid_cols, true) && !in_array(strtoupper($seg), $valid_cols, true))) {
            $fb_error = 'Invalid index column';
            return false;
        }
        $q_seg = fb_quote_identifier(in_array($seg, $valid_cols, true) ? $seg : strtoupper($seg));
        if ($q_seg === false) {
            $fb_error = 'Invalid index column';
            return false;
        }
        $quoted_segs[] = $q_seg;
    }
    if (empty($quoted_segs)) {
        $fb_error = 'No index columns specified';
        return false;
    }

    $lsql = 'CREATE ';
    if (isset($_POST['def_index_uniq'])) {
        $lsql .= 'UNIQUE ';
    }
    $lsql .= $dir.' INDEX '.$quoted_name.' ';
    $lsql .= 'ON '.$quoted_table.' ('.implode(', ', $quoted_segs).')';

    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }

    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();
    }

    if ((!isset($_POST['def_index_activ']) ||  $_POST['def_index_activ'] == false)  &&
        (empty($fb_error))) {
        alter_index($_POST['def_index_name'], 'INACTIVE');
    }

    if (empty($fb_error)) {
        $iname = strtoupper($_POST['def_index_name']);
        $indices[$iname]['table'] = $_POST['def_index_table'];
        $indices[$iname]['dir'] = $_POST['def_index_dir'];
        $indices[$iname]['uniq'] = (isset($_POST['def_index_uniq']))  ? true : false;
        $indices[$iname]['active'] = (isset($_POST['def_index_activ'])) ? true : false;
        $segs = explode(',', strtoupper($_POST['def_index_segs']));
        $indices[$iname]['seg'] = array();
        foreach ($segs as $seg) {
            $indices[$iname]['seg'][] = $seg;
        }

        return true;
    } else {
        return false;
    }
}

//
// try to modify the index $iname by recreate the index with the new settings
//
function modify_index($iname)
{
    global $dbhandle, $indices, $fb_error, $lsql;

    // alter the active/inactive status if the change was selected
    if (isset($_POST['def_index_activ'])  && $indices[$iname]['active'] == false) {
        if (alter_index($iname, 'ACTIVE')) {
            $indices[$iname]['active'] = true;
        } else {
            return false;
        }
    } elseif (!isset($_POST['def_index_activ'])  && $indices[$iname]['active'] == true) {
        if (alter_index($iname, 'INACTIVE')) {
            $indices[$iname]['active'] = false;
        } else {
            return false;
        }
    }

    // check if the index properties are modified
    $uniq_flag = (isset($_POST['def_index_uniq']))  ? true : false;
    $acti_flag = (isset($_POST['def_index_activ'])) ? true : false;
    if ($indices[$iname]['table'] != $_POST['def_index_table']
    ||  $iname != $_POST['def_index_name']
    ||  $indices[$iname]['dir']   != $_POST['def_index_dir']
    ||  $indices[$iname]['uniq']  != $uniq_flag
    ||  $indices[$iname]['active'] != $acti_flag
    ||  implode(',', $indices[$iname]['seg']) !=  strtoupper($_POST['def_index_segs'])) {

        // drop the old index
        $lsql = 'DROP INDEX '.$iname;
        if (DEBUG) {
            add_debug('lsql', __FILE__, __LINE__);
        }
        if (!@fbird_query($dbhandle, $lsql)) {
            $fb_error = fbird_errmsg();

            return false;
        }

        // try to recreate with the new properties
        if (create_index()) {
            return true;
        }

        // try to recreate the old one
        else {
            $lsql = 'CREATE ';
            if (isset($indices[$iname]['uniq'])) {
                $lsql .= 'UNIQUE ';
            }
            $lsql .= $indices[$iname]['dir']." INDEX $iname ON "
                    .$indices[$iname]['table'].' ('.implode(',', $indices[$iname]['seg']).')';
            if (DEBUG) {
                add_debug('lsql', __FILE__, __LINE__);
            }
            if (!@fbird_query($trans, $lsql)) {
                fbird_rollback($trans);
                $fb_error = fbird_errmsg();
            }

            return false;
        }
    }

    return true;
}

//
// set the index $iname active or inactive
//
function alter_index($iname, $state)
{
    global $dbhandle, $fb_error, $lsql;

    $quoted = fb_quote_identifier($iname);
    $safe_state = ($state === 'INACTIVE') ? 'INACTIVE' : 'ACTIVE';
    if ($quoted === false) {
        $fb_error = 'Invalid index name';
        return false;
    }

    $lsql = "ALTER INDEX $quoted $safe_state";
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
// drop the index $name off the database
//
function drop_index($name)
{
    global $indices, $dbhandle, $fb_error, $lsql;

    $quoted = fb_quote_identifier($name);
    if ($quoted === false) {
        $fb_error = 'Invalid index name';
        return false;
    }

    $lsql = 'DROP INDEX '.$quoted;
    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }
    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();

        return true;
    } else {
        unset($indices[$name]);

        return true;
    }
}

//
// return an array with the properties of the defined indeces
//
function get_indices($order, $dir)
{
    global $dbhandle;

    $order_field = ($order == 'name') ? 'I.RDB$INDEX_NAME' : 'I.RDB$RELATION_NAME';

    $sql = 'SELECT I.RDB$INDEX_NAME AS INAME, '
                 .'I.RDB$RELATION_NAME AS RNAME, '
                 .'I.RDB$UNIQUE_FLAG AS UFLAG, '
                 .'I.RDB$INDEX_INACTIVE AS IFLAG, '
                 .'I.RDB$INDEX_TYPE AS ITYPE, '
                 .'S.RDB$FIELD_NAME AS FNAME, '
                 .'S.RDB$FIELD_POSITION AS POS '
            .'FROM RDB$INDICES I '
            .'JOIN RDB$INDEX_SEGMENTS S '
              .'ON S.RDB$INDEX_NAME=I.RDB$INDEX_NAME '
           .'WHERE (I.RDB$SYSTEM_FLAG IS NULL  OR  I.RDB$SYSTEM_FLAG=0)'
             .'AND I.RDB$FOREIGN_KEY IS NULL '
             ."AND I.RDB\$INDEX_NAME NOT STARTING WITH 'RDB\$' "
           .'ORDER BY '.$order_field.' '.fb_sanitize_order_dir($dir);
    $trans = fbird_trans(TRANS_READ, $dbhandle);
    $res = fbird_query($trans, $sql) or fb_error();

    $indices = array();
    while ($obj = fbird_fetch_object($res)) {
        if (!isset($indices[$obj->INAME])) {
            $iname = trim($obj->INAME);
            $indices[$iname]['table'] = trim($obj->RNAME);
            $indices[$iname]['dir'] = (isset($obj->ITYPE)  &&  $obj->ITYPE == 1) ? 'DESC' : 'ASC';
            $indices[$iname]['uniq'] = (isset($obj->UFLAG)) ? true  : false;
            $indices[$iname]['active'] = (isset($obj->IFLAG)  && $obj->IFLAG == 1) ? false : true;
            $indices[$iname]['pos'] = $obj->POS;
        }
        $indices[$iname]['seg'][$obj->POS] = trim($obj->FNAME);
    }
    fbird_commit($trans);

    return $indices;
}

//
// output a html-table with a form to define/modify an index
//
// Variables:  $indexname  name of the index to modify
//             $title      headline-string for the table
function index_definition($indexname, $title)
{
    global $indices, $acc_strings;

    if ($indexname != null  &&  !isset($_POST['acc_modind_doit'])) {
        $name = $indexname;
        $table = $indices[$indexname]['table'];
        $dir = $indices[$indexname]['dir'];
        $uniq = $indices[$indexname]['uniq'];
        $active = $indices[$indexname]['active'];
        $segs = implode(',', $indices[$indexname]['seg']);
    } else {
        $name = (isset($_POST['def_index_name']))  ? $_POST['def_index_name']  : '';
        $table = (isset($_POST['def_index_table'])) ? $_POST['def_index_table'] : '';
        $dir = (isset($_POST['def_index_dir']))   ? $_POST['def_index_dir']   : 'ASC';
        $uniq = (isset($_POST['def_index_uniq']))  ? true : false;
        $active = (isset($_POST['def_index_activ'])) ? true : false;
        $segs = (isset($_POST['def_index_segs']))  ? $_POST['def_index_segs']  : '';
    }

    ?>
    <h5>
        <?php echo htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
    </h5>
<table class="table table-bordered table-hover">
    <thead>
  <tr>
    <th ><label for="def_index_name"><?php echo $acc_strings['Name'];  ?></label>     </th>
    <th ><label for="def_index_table"><?php echo $acc_strings['Table'];    ?></label>    </th>
    <th align="center" ><label for="def_index_activ"><?php echo $acc_strings['Active'];    ?></label>    </th>
    <th align="center" ><label for="def_index_uniq"><?php echo $acc_strings['Unique'];    ?></label>    </th>
    <th align="center" ><label for="def_index_dir"><?php echo $acc_strings['Sort'];    ?></label>    </th>
    <th ><label for="def_index_segs"><?php echo $acc_strings['ColExpl']; ?></label>    </th>
  </tr>
    </thead>

    <tr>
    <td >
        <input type="text" size="20" maxlength="31" name="def_index_name" id="def_index_name" value="<?php echo htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="form-control">
    </td>
    <td >
      <?php echo get_table_selectlist('def_index_table', array('noviews', 'owner'), $table, true);    ?>
    </td>
    <td align="center" >
      <input type="checkbox" name="def_index_activ" id="def_index_activ" <?php if ($active) {    echo 'checked';}    ?>>
    </td>
    <td align="center" >
      <input type="checkbox" name="def_index_uniq" id="def_index_uniq" <?php if ($uniq) { echo 'checked'; } ?> >
    </td>
    <td align="center" >
      <select name="def_index_dir" id="def_index_dir" class="form-control">
        <option<?php if ($dir == 'ASC') {    echo ' selected';}    ?>> ASC
        <option<?php if ($dir == 'DESC') {    echo ' selected';}    ?>> DESC
      </select>
    </td>
    <td >
        <input type="text" size="30" maxlength="128" name="def_index_segs" id="def_index_segs" value="<?php echo htmlspecialchars((string) $segs, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="form-control">
    </td>
  </tr>
</table>
<?php

}

//
// return the html displaying the index details in a table
//
function get_index_table($indices, $order, $dir)
{
    global $acc_strings;

    $name_url = url_session($_SERVER['SCRIPT_NAME'].'?idxorder=1&order=name');
    $table_url = url_session($_SERVER['SCRIPT_NAME'].'?idxorder=1&order=table');

    if ($order == 'name') {
        $name_title = ($dir == 'ASC') ? '*&nbsp;'.$acc_strings['Name'] : $acc_strings['Name'].'&nbsp;*';
        $table_title = $acc_strings['Table'];
    } else {
        $name_title = $acc_strings['Name'];
        $table_title = ($dir == 'ASC') ? '*&nbsp;'.$acc_strings['Table'] : $acc_strings['Table'].'&nbsp;*';
    }

    $html = "<table class=\"table table-bordered table-hover\">\n"
           ."  <tr align=\"left\">\n"
           .'    <th class="detail"><a href="'.$name_url.'">'.$name_title."</a></th>\n"
           .'    <th class="detail">'.$acc_strings['Active']."</th>\n"
           .'    <th class="detail">'.$acc_strings['Unique']."</th>\n"
           .'    <th class="detail">'.$acc_strings['Sort']."</th>\n"
           .'    <th class="detail"><a href="'.$table_url.'">'.$table_title."</a></th>\n"
           .'    <th class="detail">'.$acc_strings['Columns']."</th>\n"
           ."  </tr>\n";

    foreach ($indices as $iname => $index) {
        $uniq_flag = ($index['uniq'] == true)   ? $acc_strings['Yes'] : $acc_strings['No'];
        $active_flag = ($index['active'] == true) ? $acc_strings['Yes'] : $acc_strings['No'];
        $segs = implode(',&nbsp;', array_map('fb_escape_html', $index['seg']));

        $html .= "  <tr>\n"
                .'    <td class="detail">'.fb_escape_html($iname)."</td>\n"
                .'    <td align="center" class="detail">'.$active_flag."</td>\n"
                .'    <td align="center" class="detail">'.$uniq_flag."</td>\n"
                .'    <td class="detail">'.fb_escape_html($index['dir'])."</td>\n"
                .'    <td class="detail">'.fb_escape_html($index['table'])."</td>\n"
                .'    <td class="detail">'.$segs."</td>\n"
                ."  </tr>\n";
    }

    $html .= "</table>\n";

    return $html;
}

?>
