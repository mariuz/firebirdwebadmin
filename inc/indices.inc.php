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

    $table = trim((string) ($_POST['def_index_table'] ?? ''));
    if (!fb_validate_table_name($table)) {
        $fb_error = 'Invalid index or table name';
        return false;
    }

    $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    $raw_segs = \FirebirdWebAdmin\Database\IndexHelper::normalizeSegments((string) ($_POST['def_index_segs'] ?? ''));
    $iname_raw = trim((string) ($_POST['def_index_name'] ?? ''));
    $dir = strtoupper(trim((string) ($_POST['def_index_dir'] ?? 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';
    $built = \FirebirdWebAdmin\Database\SchemaObjectDdl::createIndex(
        $iname_raw,
        $table,
        $raw_segs,
        table_columns($table),
        $dir,
        isset($_POST['def_index_uniq']),
        $dialect
    );
    if ($built['sql'] === null) {
        $fb_error = (string) ($built['error'] ?? 'Invalid index definition');
        return false;
    }

    $lsql = $built['sql'];

    if (DEBUG) {
        add_debug('lsql', __FILE__, __LINE__);
    }

    if (!@fbird_query($dbhandle, $lsql)) {
        $fb_error = fbird_errmsg();
    }

    if ((!isset($_POST['def_index_activ']) || $_POST['def_index_activ'] == false) &&
        empty($fb_error)) {
        alter_index($iname_raw, 'INACTIVE');
    }

    if (empty($fb_error)) {
        $iname = strtoupper($iname_raw);
        $indices[$iname] = array(
            'table' => $table,
            'dir' => $dir,
            'uniq' => isset($_POST['def_index_uniq']),
            'active' => isset($_POST['def_index_activ']),
            'seg' => $raw_segs,
        );

        return true;
    }

    return false;
}

//
// try to modify the index $iname by recreate the index with the new settings
//
function modify_index($iname)
{
    global $dbhandle, $indices, $fb_error, $lsql;

    if (!isset($indices[$iname]) || !is_array($indices[$iname])) {
        $fb_error = 'Invalid index name';
        return false;
    }

    $existing = $indices[$iname];

    // alter the active/inactive status if the change was selected
    if (isset($_POST['def_index_activ']) && empty($indices[$iname]['active'])) {
        if (alter_index($iname, 'ACTIVE')) {
            $indices[$iname]['active'] = true;
        } else {
            return false;
        }
    } elseif (!isset($_POST['def_index_activ']) && !empty($indices[$iname]['active'])) {
        if (alter_index($iname, 'INACTIVE')) {
            $indices[$iname]['active'] = false;
        } else {
            return false;
        }
    }

    $submitted = array(
        'name' => (string) ($_POST['def_index_name'] ?? ''),
        'table' => (string) ($_POST['def_index_table'] ?? ''),
        'dir' => (string) ($_POST['def_index_dir'] ?? 'ASC'),
        'uniq' => isset($_POST['def_index_uniq']),
        'active' => isset($_POST['def_index_activ']),
        'segs' => (string) ($_POST['def_index_segs'] ?? ''),
    );

    if (\FirebirdWebAdmin\Database\IndexHelper::isModified((string) $iname, $indices[$iname], $submitted)) {
        // drop the old index
        $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
        $dropSql = \FirebirdWebAdmin\Database\SchemaObjectDdl::dropIndex((string) $iname, $dialect);
        if ($dropSql === null) {
            $fb_error = 'Invalid index name';
            return false;
        }
        $lsql = $dropSql;
        if (DEBUG) {
            add_debug('lsql', __FILE__, __LINE__);
        }
        if (!@fbird_query($dbhandle, $lsql)) {
            $fb_error = fbird_errmsg();

            return false;
        }

        // try to recreate with the new properties
        if (create_index()) {
            $newName = strtoupper(trim($submitted['name']));
            if ($newName !== strtoupper(trim((string) $iname))) {
                unset($indices[$iname]);
            }

            return true;
        }

        // try to recreate the old one
        $rebuilt = \FirebirdWebAdmin\Database\SchemaObjectDdl::createIndex(
            (string) $iname,
            (string) $existing['table'],
            array_values(array_map('strval', $existing['seg'])),
            array(),
            (string) $existing['dir'],
            !empty($existing['uniq']),
            $dialect
        );
        if ($rebuilt['sql'] !== null) {
            $lsql = $rebuilt['sql'];
            if (DEBUG) {
                add_debug('lsql', __FILE__, __LINE__);
            }
            if (!@fbird_query($dbhandle, $lsql)) {
                $fb_error = fbird_errmsg();
            }
        }

        return false;
    }

    return true;
}

//
// set the index $iname active or inactive
//
function alter_index($iname, $state)
{
    global $dbhandle, $fb_error, $lsql;

    $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    $sql = \FirebirdWebAdmin\Database\SchemaObjectDdl::alterIndexState((string) $iname, (string) $state, $dialect);
    if ($sql === null) {
        $fb_error = 'Invalid index name';
        return false;
    }

    $lsql = $sql;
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

        return false;
    }

    unset($indices[$name]);

    return true;
}

//
// return an array with the properties of the defined indices
//
function get_indices($order, $dir)
{
    global $dbhandle;

    $sortOrder = \FirebirdWebAdmin\Database\IndexHelper::sanitizeSortOrder((string) $order);
    $order_field = ($sortOrder === 'name') ? 'I.RDB$INDEX_NAME' : 'I.RDB$RELATION_NAME';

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
           .'ORDER BY '.$order_field.' '.fb_sanitize_order_dir($dir).', S.RDB$FIELD_POSITION ASC';
    $trans = fbird_trans(TRANS_READ, $dbhandle);
    $res = fbird_query($trans, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $rows = array();
    while ($row = fbird_fetch_assoc($res)) {
        $rows[] = $row;
    }
    fbird_free_result($res);
    fbird_commit($trans);

    return \FirebirdWebAdmin\Database\IndexHelper::parseIndexRows($rows);
}

//
// return a html-table with a form to define/modify an index
//
// Variables:  $indexname  name of the index to modify or null for a new index
//             $title      headline-string for the table
function index_definition($indexname, $title)
{
    global $indices, $acc_strings;

    if ($indexname !== null && isset($indices[$indexname]) && !isset($_POST['acc_modind_doit'])) {
        $name = (string) $indexname;
        $table = (string) ($indices[$indexname]['table'] ?? '');
        $dir = (string) ($indices[$indexname]['dir'] ?? 'ASC');
        $uniq = !empty($indices[$indexname]['uniq']);
        $active = !empty($indices[$indexname]['active']);
        $segs = isset($indices[$indexname]['seg']) && is_array($indices[$indexname]['seg'])
            ? implode(',', $indices[$indexname]['seg'])
            : '';
    } elseif ($indexname === null && !isset($_POST['acc_ind_create_doit'])) {
        $name = '';
        $table = '';
        $dir = 'ASC';
        $uniq = false;
        $active = true;
        $segs = '';
    } else {
        $name = (string) ($_POST['def_index_name'] ?? '');
        $table = (string) ($_POST['def_index_table'] ?? '');
        $dir = (string) ($_POST['def_index_dir'] ?? 'ASC');
        $uniq = isset($_POST['def_index_uniq']);
        $active = isset($_POST['def_index_activ']);
        $segs = (string) ($_POST['def_index_segs'] ?? '');
    }

    $safeTitle = htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeSegs = htmlspecialchars($segs, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tableSelect = get_table_selectlist('def_index_table', array('noviews', 'owner'), $table, true);
    $activeChecked = $active ? ' checked' : '';
    $uniqChecked = $uniq ? ' checked' : '';
    $ascSelected = ($dir === 'ASC') ? ' selected' : '';
    $descSelected = ($dir === 'DESC') ? ' selected' : '';

    return "    <h5>{$safeTitle}</h5>\n"
        ."<table class=\"table table-bordered table-hover\">\n"
        ."    <thead>\n"
        ."  <tr>\n"
        .'    <th><label for="def_index_name">'.htmlspecialchars((string) ($acc_strings['Name'] ?? 'Name'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        .'    <th><label for="def_index_table">'.htmlspecialchars((string) ($acc_strings['Table'] ?? 'Table'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        .'    <th align="center"><label for="def_index_activ">'.htmlspecialchars((string) ($acc_strings['Active'] ?? 'Active'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        .'    <th align="center"><label for="def_index_uniq">'.htmlspecialchars((string) ($acc_strings['Unique'] ?? 'Unique'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        .'    <th align="center"><label for="def_index_dir">'.htmlspecialchars((string) ($acc_strings['Sort'] ?? 'Sort'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        .'    <th><label for="def_index_segs">'.htmlspecialchars((string) ($acc_strings['ColExpl'] ?? 'Columns'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</label></th>\n"
        ."  </tr>\n"
        ."    </thead>\n"
        ."    <tr>\n"
        ."    <td>\n"
        ."        <input type=\"text\" size=\"20\" maxlength=\"31\" name=\"def_index_name\" id=\"def_index_name\" value=\"{$safeName}\" class=\"form-control\">\n"
        ."    </td>\n"
        ."    <td>\n"
        ."      {$tableSelect}\n"
        ."    </td>\n"
        ."    <td align=\"center\">\n"
        ."      <input type=\"checkbox\" name=\"def_index_activ\" id=\"def_index_activ\"{$activeChecked}>\n"
        ."    </td>\n"
        ."    <td align=\"center\">\n"
        ."      <input type=\"checkbox\" name=\"def_index_uniq\" id=\"def_index_uniq\"{$uniqChecked}>\n"
        ."    </td>\n"
        ."    <td align=\"center\">\n"
        ."      <select name=\"def_index_dir\" id=\"def_index_dir\" class=\"form-control\">\n"
        ."        <option{$ascSelected}>ASC</option>\n"
        ."        <option{$descSelected}>DESC</option>\n"
        ."      </select>\n"
        ."    </td>\n"
        ."    <td>\n"
        ."        <input type=\"text\" size=\"30\" maxlength=\"128\" name=\"def_index_segs\" id=\"def_index_segs\" value=\"{$safeSegs}\" class=\"form-control\">\n"
        ."    </td>\n"
        ."  </tr>\n"
        ."</table>\n";
}

//
// return the html displaying the index details in a table
//
function get_index_table($indices, $order, $dir)
{
    global $acc_strings;

    $name_url = url_session($_SERVER['SCRIPT_NAME'].'?idxorder=1&order=name', false);
    $table_url = url_session($_SERVER['SCRIPT_NAME'].'?idxorder=1&order=table', false);

    return \FirebirdWebAdmin\Database\IndexHelper::renderIndexTable(
        is_array($indices) ? $indices : array(),
        (string) $order,
        (string) $dir,
        (string) $name_url,
        (string) $table_url,
        is_array($acc_strings) ? $acc_strings : array()
    );
}
