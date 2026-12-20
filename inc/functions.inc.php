<?php
// Purpose        collection of little helpers etc.
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


//
// supported blob types
//
$blob_types = array('png',
    'jpg',
    'gif',
    'text',
    'html',
    'hex');

//
// the names of the session variables holding the panel informations
//
function panel_array_names()
{

    $panel_arrays = array('s_database_panels',
        's_tables_panels',
        's_accessories_panels',
        's_sql_panels',
        's_data_panels',
        's_users_panels',
        's_admin_panels');
    return $panel_arrays;
}


//
// returns a string for the usage between the html <title> tags
//
function build_title($str, $showdb = true)
{
    global $s_connected, $s_login;

    $title = 'Firebird Web Admin / ' . $str;
    if ($s_connected == true && $showdb) {
        $title .= ': ' . $s_login['database'];
    }

    return $title;
}


//
//  set an new $title for the panel $name
//
function set_panel_title($name, $title)
{

    foreach (panel_array_names() as $key => $parray) {
        global $$parray;
        foreach ($$parray as $idx => $panel) {
            if ($panel[0] == $name) {
                ${$parray}[$idx][1] = $title;
            }
        }
    }
}


//
// returns a string containing strlen($pw) stars;
// this strings are used as value in the form password fields
// to notify that there was already a password entered
//
function password_stars($pw)
{

    $length = strlen($pw);
    if ($length > 0) {
        return str_repeat('*', $length);
    } else {
        return '';
    }
}


//
// determine the Firebird datatype from the given $type/$subtype
//
function get_datatype($type, $subtype)
{

    $datatypes = get_datatypes(SERVER_FAMILY, SERVER_VERSION);

    if ($type == 16 && empty($subtype) && !isset($datatypes[16])) {
        return 'INT64';
    }

    if ($subtype == 0 or $subtype == null or $type == 261 or $type == 14) {
        return isset($datatypes[$type]) ? $datatypes[$type] : 'unknown';
    } elseif ($subtype == 1) {
        return 'NUMERIC';
    } elseif ($subtype == 2) {
        return 'DECIMAL';
    } else {
        return 'unknown';
    }
}


//
// return a string representing the dataype for the field described in the $field array
//
function get_type_string($field)
{

    if (in_array($field['type'], array_keys($GLOBALS['s_domains']))) {
        $field = $GLOBALS['s_domains'][$field['type']];
    }

    $str = $field['type'];

    switch ($field['type']) {
        case 'CHARACTER':
        case 'VARCHAR':
            if ($field['size'] > 0) {
                $str .= '(' . $field['size'] . ')';
            }
            break;
        case 'DECIMAL':
        case 'NUMERIC':
            if ($field['prec'] > 0) {
                $str .= '(' . $field['prec'];
                if ($field['scale'] > 0)
                    $str .= ',' . $field['scale'];
                $str .= ')';
            }
            break;
    }

    return $str;
}


//
// return an array with the column names of $table
//
function table_columns($table)
{
    global $s_fields;

    $columns = array();
    foreach ($s_fields[$table] as $field) {
        $columns[] = $field['name'];
    }

    return $columns;
}


//
// return true if the table $tablename contains a blob column
//
function have_blob($tablename)
{
    global $s_fields;

    foreach ($s_fields[$tablename] as $field) {
        if ($field['type'] == 'BLOB') {

            return true;
        }
    }

    return false;
}


//
// determine if $field is the field definition for a numeric field
//
function is_number($field)
{

    return is_numeric($field['type']);
}

function is_number_type($type)
{

    $numerics = array('SMALLINT', 'INTEGER', 'BIGINT', 'FLOAT', 'DOUBLE', 'DECIMAL', 'NUMERIC');

    return in_array($type, $numerics);
}

//
// create a temporary file which contains '$sql_string'
// return the filename
//
function build_sql_file($sql)
{

    $sql = str_replace("\r\n", "\n", $sql);
    $sql .= "\n";
    $tmp_dir = rtrim(TMPPATH, '/\\');
    $tmp_name = @tempnam($tmp_dir, 'fbwa_');
    if ($tmp_name === false) {
        $tmp_name = TMPPATH . bin2hex(random_bytes(16)) . '.sql';
    }

    if ($fp = fopen($tmp_name, 'wb')) {
        @chmod($tmp_name, 0600);
        fwrite($fp, $sql);
        fclose($fp);
    }

    return $tmp_name;
}


//
// build argument array and process environment for isql-fb without exposing credentials on CLI
//
function build_isql_exec_spec($args, $user = null, $pw = null)
{
    $env = array();
    if ($user !== null && $user !== '' && !getenv('ISC_USER')) {
        $env['ISC_USER'] = (string) $user;
    }
    if ($pw !== null && $pw !== '' && !getenv('ISC_PASSWORD')) {
        $env['ISC_PASSWORD'] = (string) $pw;
    }

    return array($args, $env);
}


//
// execute some sql via the isql command line tool
//
function isql_execute($sql, $user = null, $pw = null, $db = null, $host = null)
{

    $sql_file = build_sql_file($sql);
    $args = array('-m', '-i', $sql_file);

    $d_str = ($db !== null) ? (string) $db : '';
    if ($host !== null && $host !== '') {
        $d_str = $host . ':' . $d_str;
    }
    if ($d_str !== '') {
        $args[] = $d_str;
    }

    list($args, $env) = build_isql_exec_spec($args, $user, $pw);

    try {
        $result = exec_command('isql-fb', $args, false, $env);
    } finally {
        if (DEBUG_FILES !== true && is_file($sql_file)) {
            @unlink($sql_file);
        }
    }

    return $result;
}


//
// get the database metadata via the isql command line tool
//
function isql_get_metadata($user, $pw, $db, $host)
{

    $db_str = (!empty($host)) ? $host . ':' . $db : (string) $db;
    $args = array('-m', '-x');
    if ($db_str !== '') {
        $args[] = $db_str;
    }

    list($args, $env) = build_isql_exec_spec($args, $user, $pw);

    return exec_command('isql-fb', $args, false, $env);
}



function exec_command($cmd, $parameters = array(), $stderr = false, $env = array())
{
    if (!is_string($cmd) || !preg_match('/^[a-zA-Z0-9._-]+$/', $cmd)) {
        return array(array(), sprintf($GLOBALS['ERRORS']['BAD_BINPATH'], BINPATH . (string) $cmd));
    }

    $is_windows = (stripos(PHP_OS_FAMILY, 'Win') === 0);
    $exe_path = BINPATH . $cmd . ($is_windows ? '.exe' : '');
    if (!is_file($exe_path)) {
        if ($is_windows || !is_file(BINPATH . $cmd)) {
            return array(array(), sprintf($GLOBALS['ERRORS']['BAD_BINPATH'], BINPATH . $cmd));
        }
        $exe_path = BINPATH . $cmd;
    }

    if (!is_array($parameters)) {
        return array(array(), 'Invalid command arguments');
    }

    $cmd_array = array($exe_path);
    foreach ($parameters as $arg) {
        $cmd_array[] = (string) $arg;
    }

    if (DEBUG_COMMANDS === true) {
        $display_cmd = htmlspecialchars(implode(' ', $cmd_array), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $GLOBALS['externcmd'] .= ($GLOBALS['externcmd'] != '') ? '<br>' . $display_cmd : $display_cmd;
    }

    if (!is_dir(BINPATH)) {
        return array(array(), $GLOBALS['WARNINGS']['CAN_NOT_ACCESS_DIR']);
    }

    $proc_env = null;
    if (is_array($env) && count($env) > 0) {
        $base_env = getenv();
        $proc_env = is_array($base_env) ? array_merge($base_env, $env) : $env;
    }

    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );

    $process = @proc_open($cmd_array, $descriptors, $pipes, BINPATH, $proc_env);
    if (!is_resource($process)) {
        return array(array(), BINPATH . $cmd . ' could not be executed');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr_out = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $retval = proc_close($process);

    $combined = ($stderr && $stderr_out !== '') ? ($stdout . $stderr_out) : $stdout;
    $out = ($combined === '' || $combined === false)
        ? array()
        : preg_split('/\r\n|\r|\n/', rtrim($combined, "\r\n"));

    $err = '';
    if ($retval != 0 && $retval != 1) {
        $err = BINPATH . $cmd . ' returned error code ' . $retval;
    }

    return array($out, $err);
}


//
// return the index for the panel $name in the $panelarray[],
// which is one of the $s_xyz_panels[]
//
function get_panel_index($panelarray, $name)
{

    foreach ($panelarray as $index => $panel) {
        if ($panel[0] == $name) {
            return $index;
        }
    }
    return false;
}


function remove_edit_panels()
{
    global $s_edit_where, $s_edit_values, $s_edit_idx;
    global $s_data_panels, $s_sql_panels;

    for ($i = 1; $i <= $s_edit_idx; $i++) {
        $idx = get_panel_index($s_data_panels, 'dt_edit' . $i);
        if ($idx !== false) {
            array_splice($s_data_panels, $idx, 1);
        }
        $idx = get_panel_index($s_sql_panels, 'dt_edit' . $i);
        if ($idx !== false) {
            array_splice($s_sql_panels, $idx, 1);
        }
    }
    $s_edit_where = array();
    $s_edit_values = array();
    $s_edit_idx = 0;
}


// determine the name of the panel_array by inquiring the scripts name
function get_panel_array($script)
{

    if (strncmp(basename($script), 'data.php', strlen('data.php')) == 0) {
        $name = 's_data_panels';
    } elseif (strncmp(basename($script), 'sql.php', strlen('sql.php')) == 0) {
        $name = 's_sql_panels';
    }

    return $name;
}


//
// save the form vars we got from coldef_definition() in $s_coldefs[$idx]
//
function save_coldef($idx)
{
    global $s_coldefs;

    $s_coldefs[$idx] = save_datatype($idx);
    $s_coldefs[$idx]['comp'] = isset($_POST['cd_def_comp' . $idx]) ? $_POST['cd_def_comp' . $idx] : null;
    $s_coldefs[$idx]['domain'] = !empty($_POST['cd_def_domain' . $idx]) ? $_POST['cd_def_domain' . $idx] : null;
    $s_coldefs[$idx]['default'] = get_request_data('cd_def_default' . $idx);
    $s_coldefs[$idx]['check'] = get_request_data('cd_def_check' . $idx);
    $s_coldefs[$idx]['notnull'] = !empty($_POST['cd_def_notnull' . $idx]) ? $_POST['cd_def_notnull' . $idx] : null;
    $s_coldefs[$idx]['unique'] = !empty($_POST['cd_def_unique' . $idx]) ? $_POST['cd_def_unique' . $idx] : null;
    $s_coldefs[$idx]['primary'] = !empty($_POST['cd_def_primary' . $idx]) ? $_POST['cd_def_primary' . $idx] : null;
    $s_coldefs[$idx]['fk_name'] = !empty($_POST['cd_def_fk_name_' . $idx]) ? $_POST['cd_def_fk_name_' . $idx] : null;
    $s_coldefs[$idx]['fk_table'] = !empty($_POST['cd_def_fk_table_' . $idx]) ? $_POST['cd_def_fk_table_' . $idx] : null;
    $s_coldefs[$idx]['fk_column'] = !empty($_POST['cd_def_fk_col_' . $idx]) ? $_POST['cd_def_fk_col_' . $idx] : null;
    $s_coldefs[$idx]['on_update'] = !empty($_POST['cd_def_ou_' . $idx]) ? $_POST['cd_def_ou_' . $idx] : null;
    $s_coldefs[$idx]['on_delete'] = !empty($_POST['cd_def_od_' . $idx]) ? $_POST['cd_def_od_' . $idx] : null;

    if ($idx == 'mod') {
        $s_coldefs['mod']['fk_del'] = isset($_POST['cd_def_fk_del_mod']) ? true : false;
        $s_coldefs['mod']['pk_del'] = isset($_POST['cd_def_pk_del_mod']) ? true : false;
        $s_coldefs['mod']['uq_del'] = isset($_POST['cd_def_uq_del_mod']) ? true : false;
    }
}


//
// save the form vars we got from coldef_definition() in $s_coldefs[$idx]
//
function save_datatype($idx)
{

    $coldef['name'] = strtoupper(get_request_data('cd_def_name' . $idx));
    $coldef['type'] = $_POST['cd_def_type' . $idx];
    $coldef['size'] = trim($_POST['cd_def_size' . $idx]);
    $coldef['charset'] = $_POST['cd_def_charset' . $idx];
    $coldef['collate'] = (isset($_POST['cd_def_collate' . $idx])) ? $_POST['cd_def_collate' . $idx] : null;
    $coldef['prec'] = trim($_POST['cd_def_prec' . $idx]);
    $coldef['scale'] = trim($_POST['cd_def_scale' . $idx]);
    $coldef['stype'] = trim($_POST['cd_def_stype' . $idx]);
    $coldef['segsize'] = trim($_POST['cd_def_segsize' . $idx]);

    // domains only
    $coldef['default'] = get_request_data('cd_def_default');
    $coldef['check'] = get_request_data('cd_def_check');
    $coldef['notnull'] = (isset($_POST['cd_def_notnull'])) ? true : false;

    return $coldef;
}


//
// return TRUE, if the datatype for $s_coldefs[$idx] was changed in a modify panel
//
function datatype_is_modified($olddef, $coldef)
{

    $varnames = array('type', 'size', 'charset', 'prec', 'scale', 'stype', 'segsize');

    foreach ($varnames as $name) {
        if ((isset($olddef[$name]) && $olddef[$name] != $coldef[$name])
            || (!isset($coldef[$name]) && !empty($olddef[$name]))
            || (!isset($olddef[$name]) && !empty($coldef[$name]))
        ) {

            return true;
        }
    }

    return false;
}


//
// return TRUE, if the foreign key constraint of a column was changed in a modify panel
//
function column_fk_is_modified($olddef, $coldef)
{

    $varnames = array('fk_name', 'on_update', 'on_delete', 'fk_table', 'fk_column');
    foreach ($varnames as $name) {
        if ((isset($olddef[$name]) && $olddef[$name] != $coldef[$name])
            || (!isset($coldef[$name]) && !empty($olddef[$name]))
            || (!isset($olddef[$name]) && !empty($coldef[$name]))
        ) {

            return true;
        }
    }

    return false;
}


//
// return the <col_def> string for an CREATE/ALTER sql-statement
// build from $s_coldefs[$idx]
//
function build_coldef($idx, $mode = 'create')
{
    global $s_coldefs;

    if (!isset($s_coldefs[$idx]['name']))
        return '';
    $sql = "\t" . $s_coldefs[$idx]['name'] . "\t";

    if (isset($s_coldefs[$idx]['domain']) && $s_coldefs[$idx]['domain'] != '') {
        $sql .= $s_coldefs[$idx]['domain'];
    } elseif (isset($s_coldefs[$idx]['comp']) && $s_coldefs[$idx]['comp'] != '') {
        $sql .= 'COMPUTED BY (' . $s_coldefs[$idx]['comp'] . ')';
    } elseif (isset($s_coldefs[$idx]['type'])) {
        $sql .= build_datatype($s_coldefs[$idx], 'column', $mode);
    } else {
        return '';
    }

    if (isset($s_coldefs[$idx]['default']) && $s_coldefs[$idx]['default'] != '') {
        $sql .= " DEFAULT " . $s_coldefs[$idx]['default'];
    }

    if (isset($s_coldefs[$idx]['notnull']) && $s_coldefs[$idx]['notnull'] != '') {
        $sql .= ' NOT null';
    }

    if (isset($s_coldefs[$idx]['unique']) && $s_coldefs[$idx]['unique'] != '') {
        $sql .= ' UNIQUE';
    }

    if (isset($s_coldefs[$idx]['check']) && $s_coldefs[$idx]['check'] != '') {
        $sql .= ' CHECK (' . $s_coldefs[$idx]['check'] . ')';
    }

    if ('alter' == $mode && isset($s_coldefs[$idx]['primary'])) {
        $sql .= ' PRIMARY KEY';
    }

    if (isset($s_coldefs[$idx]['fk_table']) && $s_coldefs[$idx]['fk_table'] != '') {

        if (isset($s_coldefs[$idx]['fk_name']) && $s_coldefs[$idx]['fk_name'] != '') {
            $sql .= ' CONSTRAINT ' . $s_coldefs[$idx]['fk_name'];
        }

        $sql .= ' REFERENCES ' . $s_coldefs[$idx]['fk_table'];

        if (isset($s_coldefs[$idx]['fk_column']) && $s_coldefs[$idx]['fk_column'] != '') {
            $sql .= ' (' . $s_coldefs[$idx]['fk_column'] . ')';
        }

        if (isset($s_coldefs[$idx]['on_update']) && $s_coldefs[$idx]['on_update'] != '') {
            $sql .= ' ON UPDATE ' . $s_coldefs[$idx]['on_update'];
        }

        if (isset($s_coldefs[$idx]['on_delete']) && $s_coldefs[$idx]['on_delete'] != '') {
            $sql .= ' ON DELETE ' . $s_coldefs[$idx]['on_delete'];
        }
    }

    if (isset($s_coldefs[$idx]['collate']) && $s_coldefs[$idx]['collate'] != '') {
        $sql .= ' COLLATE ' . $s_coldefs[$idx]['collate'];
    }

    return $sql;
}


//
// return the <datatype> string for an CREATE/ALTER sql-statement
// build from $s_coldefs[$idx]
//
function build_datatype($defs, $type = 'column', $mode = 'create')
{

    $datatype = $defs['type'];
    $sql = '';

    switch ($datatype) {
        case 'CHARACTER':
        case 'VARCHAR':
            $sql .= $datatype;
            if ($defs['size'] > 0) {
                $sql .= ' (' . $defs['size'] . ')';
            }
            if (!empty($defs['charset']) && $defs['charset'] != 'NONE') {
                $sql .= ' CHARACTER SET ' . $defs['charset'];
            }
            break;
        case 'DECIMAL':
        case 'NUMERIC':
            $sql .= $datatype;
            if ($defs['prec'] > 0) {
                $sql .= ' (' . $defs['prec'];
                if ($defs['scale'] > 0)
                    $sql .= ',' . $defs['scale'];
                $sql .= ')';
            }
            break;
        case 'BLOB':
            $sql .= $datatype;
            if ($defs['stype'] != '')
                $sql .= ' SUB_TYPE ' . $defs['stype'];
            if ($defs['segsize'] != '')
                $sql .= ' SEGMENT SIZE ' . $defs['segsize'];
            if (!empty($defs['charset']) && $defs['charset'] != 'NONE')
                $sql .= ' CHARACTER SET ' . $defs['charset'];
            break;
        case 'DOUBLE':
            $sql .= 'DOUBLE PRECISION';
            break;
        default:
            $sql .= $datatype;
    }

    return $sql;
}


//
// return the firebird charactersets in an array
//
function get_charsets()
{
    global $dbhandle;

    $sql = 'SELECT CS.RDB$CHARACTER_SET_NAME AS NAME,'
        . ' CS.RDB$CHARACTER_SET_ID AS ID,'
        . ' CO.RDB$COLLATION_NAME AS CNAME,'
        . ' CO.RDB$COLLATION_ID AS CID'
        . ' FROM RDB$CHARACTER_SETS CS'
        . ' INNER JOIN RDB$COLLATIONS CO'
        . ' ON CS.RDB$CHARACTER_SET_ID=CO.RDB$CHARACTER_SET_ID'
        . ' ORDER BY CS.RDB$CHARACTER_SET_NAME, CO.RDB$COLLATION_NAME';
    $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);

    $charsets = array();
    while ($obj = fbird_fetch_object($res)) {
        $charsets[$obj->ID]['name'] = trim($obj->NAME);
        $charsets[$obj->ID]['collations'][$obj->CID] = trim($obj->CNAME);
    }
    fbird_free_result($res);

    return $charsets;
}


//
// check for existing dependecies of a db object which will cause dropping the object to fail
//
// Parameters: $type   see the object-type definitions in firebird.inc.php
//             $name   object name in RDB$DEPENEDENCIES.RDB$DEPENDED_ON_NAME
//             $fname  optional fieldname in  RDB$DEPENEDENCIES.RDB$FIELD_NAME
//
// Result: array  with one entry for every existing dependency
//                the entries are array with a 'type' and a 'name' index
function get_dependencies($type, $name, $fname = null)
{
    global $dbhandle;

    $type = (int) $type;
    switch ($type) {
        case OT_RELATION:
            $ignore = array(OT_COMPUTED_FIELD);
            break;
        default:
            $ignore = array();
    }
    $ignore_str = !empty($ignore) ? ' AND D.RDB$DEPENDENT_TYPE NOT IN (' . implode(',', $ignore) . ')' : '';

    $params = array((string) $name);
    $field_str = '';
    if ($fname !== null) {
        $field_str = ' AND D.RDB$FIELD_NAME=?';
        $params[] = (string) $fname;
    }
    $params[] = $type;

    $sql = 'SELECT DISTINCT D.RDB$DEPENDENT_NAME DNAME,'
        . ' T.RDB$TYPE_NAME DTYPE'
        . ' FROM RDB$DEPENDENCIES D'
        . ' INNER JOIN RDB$TYPES T'
        . ' ON D.RDB$DEPENDENT_TYPE=T.RDB$TYPE'
        . ' WHERE D.RDB$DEPENDED_ON_NAME=?'
        . $field_str
        . $ignore_str
        . ' AND D.RDB$DEPENDED_ON_TYPE=?'
        . " AND T.RDB\$FIELD_NAME='RDB\$OBJECT_TYPE'"
        . ' AND NOT EXISTS (SELECT RDB$TRIGGER_NAME '
        . ' FROM RDB$CHECK_CONSTRAINTS C'
        . ' WHERE C.RDB$TRIGGER_NAME=D.RDB$DEPENDENT_NAME)';
    $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($query, ...$params) or fb_error(__FILE__, __LINE__, $sql);
    $dependencies = array();
    while ($row = fbird_fetch_object($res)) {
        $dependencies[] = array('type' => $row->DTYPE,
            'name' => $row->DNAME);
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return $dependencies;
}


//
// build the part of a message string from a dependecies array
//
function dependencies_string($dependencies)
{

    $str = '<br>';
    foreach ($dependencies as $dep) {
        $str .= fb_escape_html($dep['type']) . ' : ' . fb_escape_html($dep['name']) . "<br>\n";
    }

    return $str;
}


//
// connect the database using the values from the login panel
//
function db_connect()
{
    global $s_login;

    $db_path = ($s_login['host'] == '') ? $s_login['database'] : $s_login['host'] . ':' . $s_login['database'];

    $dbh = fbird_connect(
        (string) $db_path,
        (string) ($s_login['user'] ?? ''),
        (string) ($s_login['password'] ?? ''),
        (string) ($s_login['charset'] ?? ''),
        (int) ($s_login['cache'] ?? 0),
        (int) ($s_login['dialect'] ?? 0),
        (string) ($s_login['role'] ?? '')
    );

    if ($dbh) {
        return $dbh;
    }

    return false;
}

//
// check if $host is allowed by $ALLOWED_HOSTS
//
function is_allowed_host($host)
{
    global $ALLOWED_HOSTS;

    if (!isset($ALLOWED_HOSTS) || !is_array($ALLOWED_HOSTS) || count($ALLOWED_HOSTS) === 0) {
        return true;
    }

    $normalized = strtolower(trim((string) $host));
    foreach ($ALLOWED_HOSTS as $allowed) {
        if ($normalized === strtolower(trim((string) $allowed))) {
            return true;
        }
    }

    return false;
}

//
// check if $filename is allowed by $ALLOWED_FILES OR $ALLOWED_DIRS
//
function is_allowed_db($filename)
{
    global $ALLOWED_FILES, $ALLOWED_DIRS;

    if (!is_string($filename) || $filename === '' || strpos($filename, "\0") !== false) {
        return false;
    }

    $is_win = (stripos(PHP_OS_FAMILY, 'Win') === 0);
    $cmp_func = $is_win ? 'strcasecmp' : 'strcmp';

    // Resolve realpath for existing files, or parent directory realpath + basename for new files
    $resolved = @realpath($filename);
    if ($resolved === false) {
        $parent = @realpath(dirname($filename));
        $base = basename($filename);
        if ($parent !== false && $base !== '' && $base !== '.' && $base !== '..' && !preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $filename)) {
            $resolved = rtrim($parent, '/\\') . DIRECTORY_SEPARATOR . $base;
        }
    }

    if (isset($ALLOWED_FILES) && is_array($ALLOWED_FILES) && count($ALLOWED_FILES) > 0) {
        foreach ($ALLOWED_FILES as $file) {
            if ($cmp_func($filename, $file) === 0) {
                return true;
            }
            $allowed_real = @realpath($file);
            if ($resolved !== false && $allowed_real !== false && $cmp_func($resolved, $allowed_real) === 0) {
                return true;
            }
        }
        return false;
    }

    if (isset($ALLOWED_DIRS) && is_array($ALLOWED_DIRS) && count($ALLOWED_DIRS) > 0) {
        if (preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $filename)) {
            return false;
        }
        $target_dir = ($resolved !== false) ? dirname($resolved) : rtrim(dirname($filename), '/\\');
        foreach ($ALLOWED_DIRS as $dir) {
            $allowed_dir = @realpath($dir);
            if ($allowed_dir === false) {
                $allowed_dir = rtrim($dir, '/\\');
            }
            $allowed_dir = rtrim($allowed_dir, '/\\');
            if ($cmp_func($target_dir, $allowed_dir) === 0) {
                return true;
            }
        }
        return false;
    }

    return true;
}


//
// pull the content of a blob out of the database
//
function get_blob_content($sql, $params = array())
{
    global $dbhandle;

    if (!empty($params)) {
        $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
        $res = fbird_execute($query, ...$params) or fb_error(__FILE__, __LINE__, $sql);
    } else {
        $query = null;
        $res = fbird_query($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    }
    $row = fbird_fetch_row($res);
    if ($row && $row[0] !== null && ($blob_handle = @fbird_blob_open($dbhandle, $row[0]))) {
        $blob_info = fbird_blob_info($dbhandle, $row[0]);
        $blob_length = isset($blob_info[0]) ? (int) $blob_info[0] : 0;
        $blob = ($blob_length > 0) ? (string) fbird_blob_get($blob_handle, $blob_length) : '';
        fbird_blob_close($blob_handle);
    } else {
        $blob = 'not a blob!';
    }
    fbird_free_result($res);
    if ($query !== null) {
        fbird_free_query($query);
    }

    return $blob;
}


//
// query a fields default value and return it as a string
//
function get_field_default($tablename, $fieldname)
{

    $dsource = get_blob_content(
        'SELECT RDB$DEFAULT_SOURCE FROM RDB$RELATION_FIELDS WHERE RDB$FIELD_NAME=? AND RDB$RELATION_NAME=?',
        array((string) $fieldname, (string) $tablename)
    );

    preg_match("/DEFAULT\s+'?(([^']*)|(\d*))'?/", $dsource, $matches);
    $default = ifsetor($matches[1]);

    return $default;
}


//
// query a fields computed source value and return it as a string
//
function get_field_computed_source($tablename, $fieldname)
{

    $csource = get_blob_content(
        'SELECT F.RDB$COMPUTED_SOURCE'
        . ' FROM RDB$RELATION_FIELDS R'
        . ' INNER JOIN RDB$FIELDS F'
        . ' ON F.RDB$FIELD_NAME=R.RDB$FIELD_SOURCE'
        . ' WHERE R.RDB$FIELD_NAME=? AND R.RDB$RELATION_NAME=?',
        array((string) $fieldname, (string) $tablename)
    );
    return $csource;
}


//
// complete the fields properties array ($s_fields) for the fields with default values
//
function get_table_defaults_sources($tablename, $fields)
{

    foreach ($fields[$tablename] as $idx => $field) {
        if (!isset($field['default']) || !empty($field['dsource'])) {
            continue;
        }
        $fields[$tablename][$idx]['dsource'] = get_field_default($tablename, $field['name']);
    }

    return $fields;
}


//
// complete the fields properties array ($s_fields) for computed fields
//
function get_table_computed_sources($tablename, $fields)
{

    foreach ($fields[$tablename] as $idx => $field) {
        if (!isset($field['comp']) || !empty($field['csource'])) {
            continue;
        }
        $fields[$tablename][$idx]['csource'] = get_field_computed_source($tablename, $field['name']);
    }

    return $fields;
}


//
// return the column names of a table in an array
//
function get_table_fields($name)
{
    global $dbhandle;

    // get the field names and types
    $sql = 'SELECT RDB$FIELD_NAME AS FNAME'
        . ' FROM RDB$RELATION_FIELDS'
        . ' WHERE RDB$RELATION_NAME=?'
        . ' ORDER BY RDB$FIELD_NAME';

    $query = fbird_prepare($dbhandle, $sql) or fb_error(__FILE__, __LINE__, $sql);
    $res = fbird_execute($query, (string) $name) or fb_error(__FILE__, __LINE__, $sql);

    $columns = array();
    while ($row = fbird_fetch_object($res)) {
        $columns[] = trim($row->FNAME);
    }
    fbird_free_result($res);
    fbird_free_query($query);

    return $columns;
}


//
//  return the number of rows in $tablename
//
function get_table_count($tablename)
{

    $quoted_table = fb_quote_identifier($tablename);
    if ($quoted_table === false) {
        return false;
    }

    $sql = 'SELECT COUNT(*) AS CNT FROM ' . $quoted_table;
    $res = fbird_query($GLOBALS['dbhandle'], $sql)
    or $fb_error .= fbird_errmsg() . "<br>\n";
    $count = false;
    if (is_resource($res)) {
        $row = fbird_fetch_row($res);
        $count = $row[0];
        fbird_free_result($res);
    }

    return $count;
}


//
// update the specified dataset
//
function update_row($table, $cols, $values, $condition)
{

    $quoted_table = fb_quote_identifier($table);
    if ($quoted_table === false) {
        return 'Invalid table name';
    }

    $allowed_cols = isset($GLOBALS['s_fields'][$table]) ? table_columns($table) : array();
    $parsed_where = fb_parse_simple_where($condition, $allowed_cols);
    if ($parsed_where === false) {
        return 'Invalid WHERE condition';
    }

    $set_parts = array();
    foreach ($cols as $col) {
        $quoted_col = fb_quote_identifier($col);
        if ($quoted_col === false || (!empty($allowed_cols) && !in_array($col, $allowed_cols, true))) {
            return 'Invalid column name';
        }
        $set_parts[] = $quoted_col . '=?';
    }

    $sql = 'UPDATE ' . $quoted_table
        . ' SET ' . implode(', ', $set_parts)
        . ' WHERE ' . $parsed_where['sql'];
    if (DEBUG) add_debug('$sql: ' . $sql, __FILE__, __LINE__);

    $converted = array();
    foreach (array_values($values) as $v) {
        $converted[] = is_string($v) ? html_to_fb_charset($v) : $v;
    }
    foreach ($parsed_where['params'] as $p) {
        $converted[] = is_string($p) ? html_to_fb_charset($p) : $p;
    }

    $query = fbird_prepare($GLOBALS['dbhandle'], $sql) or fb_error(__FILE__, __LINE__, $sql);
    $fb_error = '';
    fbird_execute($query, ...$converted)
    or $fb_error = fbird_errmsg();
    fbird_free_query($query);

    return $fb_error;
}


//
// insert a dataset init a table
//
function insert_row($table, $cols, $values)
{

    $quoted_table = fb_quote_identifier($table);
    if ($quoted_table === false) {
        return 'Invalid table name';
    }

    $allowed_cols = isset($GLOBALS['s_fields'][$table]) ? table_columns($table) : array();
    $quoted_cols = array();
    foreach ($cols as $col) {
        $quoted_col = fb_quote_identifier($col);
        if ($quoted_col === false || (!empty($allowed_cols) && !in_array($col, $allowed_cols, true))) {
            return 'Invalid column name';
        }
        $quoted_cols[] = $quoted_col;
    }

    $sql = 'INSERT INTO ' . $quoted_table . ' (' . implode(', ', $quoted_cols) . ')'
        . ' VALUES (' . substr(str_repeat('?, ', count($values)), 0, -2) . ')';
    if (DEBUG) add_debug('$sql: ' . $sql, __FILE__, __LINE__);

    $converted = array();
    foreach (array_values($values) as $v) {
        $converted[] = is_string($v) ? html_to_fb_charset($v) : $v;
    }

    $query = fbird_prepare($GLOBALS['dbhandle'], $sql) or fb_error(__FILE__, __LINE__, $sql);
    $fb_error = '';
    fbird_execute($query, ...$converted)
    or $fb_error = fbird_errmsg();
    fbird_free_query($query);

    return $fb_error;
}


//
// determine the server type and version from the server setting from the login panel
//
function server_info($server_string)
{

    preg_match('/([A-Z]+)_([0-9]+).([0-9]+)/', $server_string, $matches);
    $family = count($matches) == 4 ? $matches[1] : '';
    $version = count($matches) == 4 ? $matches[2] . $matches[3] : 0;

    return array($family, $version);
}


//
// sanitize an export download filename to prevent header injection and path traversal
//
function sanitize_export_filename($filename)
{
    $name = basename(str_replace(array("\r", "\n", "\0", '\\'), '', (string) $filename));
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    $name = ltrim($name, '.');

    return ($name !== '') ? $name : 'export.dat';
}

//
// send the http headers for a file download
//
function send_export_headers($mimetype, $filename)
{
    $safe_mime = str_replace(array("\r", "\n"), '', (string) $mimetype);
    $safe_name = sanitize_export_filename($filename);

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $safe_mime);
    header('Content-Disposition: attachment; filename="' . $safe_name . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
}


//
// send http-headers to prevent browser-caching, set charset, and apply security headers
//
function send_http_headers()
{

    $now = gmdate('D, d M Y H:i:s') . ' GMT';
    header('Expires: 0');
    header('Last-Modified: ' . $now);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Cache-Control: pre-check=0, post-check=0, max-age=0');
    header('Pragma: no-cache');

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://code.jquery.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://oss.maxcdn.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' https://cdn.jsdelivr.net data:; img-src 'self' data:; frame-ancestors 'self';");
    if (fbwa_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    header('Content-Type: text/html; charset=' . $GLOBALS['charset']);
}


// starting sequence for all html pages
function html_head($title)
{
    $safe_title = htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_charset = htmlspecialchars((string) ($GLOBALS['charset'] ?? 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return <<<EOT
	<!DOCTYPE html>
        <html>
        <head>
          <title>$safe_title</title>
	  <meta http-equiv="Content-type" content="text/html;charset=$safe_charset">
	  <meta name="viewport" content="width=device-width, initial-scale=1.0">
	  <link href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" rel="stylesheet">
	  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap-theme.min.css">
	  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	  <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
          <script src="./js/miscellaneous.js" type="text/javascript"></script>
	</head>
EOT;
}


//
// return the html for the tabmenu
//
function get_tabmenu($page)
{

    $menuentries = array('Database' => url_session('database.php'),
        'Tables' => url_session('tables.php'),
        'Accessories' => url_session('accessories.php'),
        'SQL' => url_session('sql.php'),
        'Data' => url_session('data.php'),
        'Users' => url_session('user.php'),
        'Admin' => url_session('admin.php'));

    $html = "<ul class=\"nav nav-pills nav-justified\">\n";

    foreach ($menuentries as $item => $script) {
        $p_count = (isset($_SESSION['s_' . strtolower($item) . '_panels']) && is_array($_SESSION['s_' . strtolower($item) . '_panels'])) ? count($_SESSION['s_' . strtolower($item) . '_panels']) : 0;
        if ($p_count == 1) {
            continue;
        }
        $class = $page == $item ? 'active' : '';

        $html .= '    <li class="' . $class . "\">\n"
            . '      <a class="menu-link" href="' . $script . '">' . (isset($GLOBALS['menu_strings'][$item]) ? $GLOBALS['menu_strings'][$item] : $item) . "</a>\n"
            . "    </li>\n";
    }

    $html .= "</ul>\n";

    return $html;
}

//
// return the html for the tabmenu
//
function get_tabmenu_top_fixed($page)
{

    $menuentries = array('Database' => url_session('database.php'),
        'Tables' => url_session('tables.php'),
        'Accessories' => url_session('accessories.php'),
        'SQL' => url_session('sql.php'),
        'Data' => url_session('data.php'),
        'Users' => url_session('user.php'),
        'Admin' => url_session('admin.php'));

    $html = "<ul class=\"nav navbar-nav\">\n";

    foreach ($menuentries as $item => $script) {
        $p_count = (isset($_SESSION['s_' . strtolower($item) . '_panels']) && is_array($_SESSION['s_' . strtolower($item) . '_panels'])) ? count($_SESSION['s_' . strtolower($item) . '_panels']) : 0;
        if ($p_count == 1) {
            continue;
        }
        $class = ($page == $item) ? ' class="active"' : '';

        $html .= '<li' . $class . '>'
                   . '      <a class="menu-link" href="' . $script . '">' . (isset($GLOBALS['menu_strings'][$item]) ? $GLOBALS['menu_strings'][$item] : $item) . "</a>\n"
            . "    </li>\n";
    }

    $html .= "</ul>\n";

    return $html;
}

//
// redirect the client to $url
//
function redirect($url)
{
    $clean_url = str_replace(array("\r", "\n"), '', (string) $url);

    if (META_REDIRECT === true) {
        $safe_url = htmlspecialchars($clean_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo "<head>\n"
            . '  <meta http-equiv="refresh" content="0; URL=' . $safe_url . "\">\n"
            . "</head>\n";
    } else {
        header('Location: ' . $clean_url);
    }

    exit;
}


//
// print fbird_errmsg() and stop the script
//
function fb_error($file = '', $line = '', $sql = '')
{
    $safe_file = htmlspecialchars((string) $file, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_line = htmlspecialchars((string) $line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_sql = htmlspecialchars((string) $sql, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_msg = htmlspecialchars((string) (function_exists('fbird_errmsg') ? fbird_errmsg() : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    echo '<pre><b>Firebird Error</b><br>'
        . 'file: ' . $safe_file . ', line: ' . $safe_line . '<br>'
        . 'statement: ' . $safe_sql . '<br>'
        . 'fbird_errmsg: ' . $safe_msg . '</pre>';
    exit;
}


//
// examine the version of the running php interpreter
//
function get_php_version()
{

    preg_match('/^([0-9]+).([0-9]+).([0-9]+)/', phpversion(), $matches);

    $vinfo = array('VER' => $matches[1],
        'SUB' => ((strlen($matches[2]) > 0) ? $matches[2] : 0),
        'MIN' => ((strlen($matches[3]) > 0) ? $matches[3] : 0)
    );
    return $vinfo;
}


//
// adjust language-specific items to a new LANGUAGE setting
//
function fix_language()
{
    global $ptitle_strings;

    foreach (panel_array_names() as $key => $parray) {
        global $$parray;
        foreach ($$parray as $idx => $panel) {

            // skip edit- and confirmation-panels
            if (!isset($ptitle_strings[$panel[0]])) {
                continue;
            }

            ${$parray}[$idx][1] = $ptitle_strings[$panel[0]];
        }
    }
}


//
// handler for php errors, $php_error is displayed on the info-panel
//
function error_handler($errno, $errmsg, $file, $line, $errstack = null)
{
    global $php_error, $warning;

    if (stristr($errmsg, 'ibase') == true) {
        return;
    }

    if (!(error_reporting() & $errno)) {
        return;
    }

    $log_msg = "PHP Error [$errno]: $errmsg in $file on line $line";
    error_log($log_msg);

    if (E_ERROR & $errno) {
        $php_error .= "$errmsg<br>\n"
            . "in file: $file, line $line<br>\n";
    } else {
        $warning .= "php: $errmsg<br>\n"
            . "in file: $file, line $line<br>\n";
    }
}


//
// store the customizing datas in a cookie named 'ibwa_customize'
//
function set_customize_cookie($customize)
{

    // don't save rubbish if the session is gone
    if (empty($customize['color'])) {
        return;
    }

    $clean_cookie_token = function ($val) {
        return str_replace(array("\r", "\n", '|', '#'), '', (string) $val);
    };

    $settings = get_customize_cookie_version() . "\n"
        . sanitize_language_name($customize['language']) . "\n"
        . (int) ((bool) $customize['askdel']) . "\n"
        . implode('|', array_map('intval', $customize['enter'])) . "\n";

    $fk_lookup = '';
    foreach ($customize['fk_lookups'] as $tablename => $table_lookups) {
        if (empty($tablename) || empty($table_lookups)) {
            continue;
        }
        $fk_lookup .= $clean_cookie_token($tablename) . '|';
        foreach ($table_lookups as $fk_column => $lookup_column) {
            if (empty($fk_column) || empty($lookup_column)) {
                continue;
            }
            $fk_lookup .= $clean_cookie_token($fk_column) . '|' . $clean_cookie_token($lookup_column) . '|';
        }
        $fk_lookup[(strlen($fk_lookup) - 1)] = '#';
    }
    $fk_lookup = substr($fk_lookup, 0, -1);
    $settings .= $fk_lookup . "\n";

    $wts = '';
    foreach ($customize['wt'] as $database => $wt) {
        if (empty($database)) {
            continue;
        }
        $safe_wt = array_map($clean_cookie_token, $wt);
        $wts .= $clean_cookie_token($database) . '|' . implode('|', $safe_wt) . '#';
    }
    $wts = substr($wts, 0, -1);
    $settings .= $wts . "\n";

    $pstate = '';
    foreach (panel_array_names() as $pname) {
        foreach ($GLOBALS[$pname] as $panel) {
            $settings .= $panel[0] . '|';
            $pstate .= $panel[2] == 'open' ? '1' : '0';
        }
        $settings = substr($settings, 0, -1) . "\n";
    }
    $settings .= $pstate;

    $cookie_opts = array(
        'expires' => time() + 60 * 60 * 24 * 180,
        'path' => '/',
        'secure' => fbwa_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    );
    setcookie(get_customize_cookie_name(), $settings, $cookie_opts);
}

//
// detect whether the current request is over HTTPS
//
function fbwa_is_https()
{
    if (defined('PROTOCOL') && strtolower(PROTOCOL) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }

    return false;
}

//
// start PHP session with hardened cookie and strict-mode settings
//
function fbwa_start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI !== 'cli') {
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_trans_sid', '0');

        session_set_cookie_params(array(
            'lifetime' => 0,
            'path' => '/',
            'secure' => fbwa_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    }

    session_start();
}

//
// return or generate the per-session CSRF token
//
function csrf_token()
{
    if (empty($_SESSION['s_csrf_token']) || !is_string($_SESSION['s_csrf_token'])) {
        $_SESSION['s_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['s_csrf_token'];
}

//
// return a hidden form input containing the current CSRF token
//
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\">\n";
}

//
// validate a submitted CSRF token against the session token
//
function verify_csrf_token($token = null)
{
    if ($token === null) {
        if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            $token = $_POST['csrf_token'];
        } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        } else {
            return false;
        }
    }

    if (!is_string($token) || $token === '' || empty($_SESSION['s_csrf_token']) || !is_string($_SESSION['s_csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['s_csrf_token'], $token);
}

//
// check whether a SQL statement matches any entry in $SQL_DISABLE,
// stripping leading/inline SQL comments and normalizing whitespace first
//
function is_sql_command_disabled($sql_cmd, $disabled_list)
{
    if (!is_array($disabled_list) || empty($disabled_list) || !is_string($sql_cmd)) {
        return false;
    }

    // Strip block comments and line comments, then normalize whitespace
    $clean = preg_replace('/\/\*.*?\*\//s', ' ', $sql_cmd);
    $clean = preg_replace('/--[^\r\n]*/', ' ', $clean);
    $clean = trim(preg_replace('/\s+/', ' ', $clean));

    foreach ($disabled_list as $disable) {
        $norm_disable = trim(preg_replace('/\s+/', ' ', (string) $disable));
        if ($norm_disable === '') {
            continue;
        }
        $pattern = '/^' . preg_quote($norm_disable, '/') . '(?:\b|\s|$)/i';
        if (preg_match($pattern, $clean) === 1) {
            return $disable;
        }
    }

    return false;
}


//
// restore the customizing from the string fetched out of the cookie 'ibwa_customize'
//
function set_customize_settings($cookie_string)
{

    $settings = explode("\n", (string) $cookie_string);

    if (!isset($settings[0]) || $settings[0] != get_customize_cookie_version() || count($settings) < 10) {

        return get_customize_defaults();
    }

    $customize = get_customize_defaults();

    $customize['language'] = sanitize_language_name($settings[2]);

    $customize['askdel'] = (int) ((bool) $settings[6]);

    $enter_parts = explode('|', $settings[7]);
    if (count($enter_parts) >= 3) {
        $customize['enter']['another_row'] = (bool) $enter_parts[0];
        $customize['enter']['fk_lookup'] = (bool) $enter_parts[1];
        $customize['enter']['as_new'] = (bool) $enter_parts[2];
    }

    $customize['fk_lookups'] = array();
    $tables = explode('#', $settings[8]);
    foreach ($tables as $tvalues) {
        if ($tvalues === '') {
            continue;
        }
        $values = explode('|', $tvalues);
        if ((count($values) - 1) % 2 != 0) {
            continue;
        }

        $tindex = array_shift($values);
        for ($cnt = 0; $cnt < count($values); $cnt += 2) {
            $customize['fk_lookups'][$tindex][$values[$cnt]] = $values[($cnt + 1)];
        }
    }

    $customize['wt'] = array();
    $wts = explode('#', $settings[9]);
    foreach ($wts as $wt) {
        if ($wt === '') {
            continue;
        }
        $wt_parts = explode('|', $wt);
        if (count($wt_parts) < 5) {
            continue;
        }
        list($database, $table, $start, $order, $direction) = $wt_parts;
        $customize['wt'][$database] = array('table' => $table,
            'start' => max(1, (int) $start),
            'order' => $order,
            'dir' => (strtoupper($direction) === 'DESC') ? 'DESC' : 'ASC');
    }

    return $customize;
}


//
// return the cookie version number
// increase if the format of the customize-cookie changes
//
function get_customize_cookie_version()
{

    return 3;
}


//
// return the name for customize cookie
//
function get_customize_cookie_name()
{

    return 'ibwa_customize2';
}


//
// return the default values for all customize properties as defined in inc/configuration.inc.php
//
function get_customize_defaults($useragent = null)
{
    $ie = (isset($useragent) && is_array($useragent) && isset($useragent['ie'])) ? $useragent['ie'] : false;

    return array('color' => array('background' => COLOR_BACKGROUND,
        'panel' => COLOR_PANEL,
        'area' => COLOR_AREA,
        'headline' => COLOR_HEADLINE,
        'menuborder' => COLOR_MENUBORDER,
        'iframeborder' => COLOR_IFRAMEBORDER,
        'iframebackground' => COLOR_IFRAMEBACKGROUND,
        'link' => COLOR_LINK,
        'linkhover' => COLOR_LINKHOVER,
        'selectedrow' => COLOR_SELECTEDROW,
        'selectedinput' => COLOR_SELECTEDINPUT,
        'firstrow' => COLOR_FIRSTROW,
        'secondrow' => COLOR_SECONDROW),
        'language' => LANGUAGE,
        'fontsize' => ($ie ? 8 : 11),
        'textarea' => array('cols' => SQL_AREA_COLS,
            'rows' => SQL_AREA_ROWS),
        'iframeheight' => IFRAME_HEIGHT,

        'askdel' => (CONFIRM_DELETE ? 1 : 0),
        'enter' => array('another_row' => true,
            'fk_lookup' => true,
            'as_new' => false),
        'fk_lookups' => array(),
        'wt' => array(),
    );

}

//
// return the supported language names
//
function get_customize_languages()
{
    return array('Czech', 'Dutch', 'English', 'German', 'Hungarian', 'Japanese', 'Polish', 'Portuguese, Brazilian', 'Romanian',
                    'Russian', 'Spanish');
}

//
// explicit allowlist mapping normalized language names to language filenames in lang/
//
function get_allowed_language_files()
{
    return array(
        'czech' => 'Czech.inc.php',
        'dutch' => 'dutch.inc.php',
        'english' => 'english.inc.php',
        'german' => 'german.inc.php',
        'hungarian' => 'hungarian.inc.php',
        'japanese' => 'japanese.inc.php',
        'polish' => 'polish.inc.php',
        'portuguese, brazilian' => 'Portuguese, Brazilian.inc.php',
        'romanian' => 'Romanian.inc.php',
        'russian' => 'Russian.inc.php',
        'spanish' => 'spanish.inc.php',
    );
}

//
// validate a requested language name against the allowlist; fall back to LANGUAGE
//
function sanitize_language_name($lang)
{
    if (!is_string($lang) || $lang === '') {
        return LANGUAGE;
    }

    $allowed = get_allowed_language_files();
    $key = strtolower(trim($lang));
    if (isset($allowed[$key])) {
        return substr($allowed[$key], 0, -8);
    }

    return LANGUAGE;
}

// to prevent file not found, case-sensitivity errors, or path traversal
function get_language_file($path = null, $lang = null)
{
    if ($path === null || $path === '') {
        $path = '.' . DIRECTORY_SEPARATOR . 'lang';
    }
    $path = rtrim($path, '/\\');

    if ($lang !== null && is_string($lang) && $lang !== '' && $lang !== '1') {
        $requested = $lang;
    } elseif (isset($_SESSION['s_cust']['language']) && is_string($_SESSION['s_cust']['language']) && $_SESSION['s_cust']['language'] !== '' && $_SESSION['s_cust']['language'] !== '1') {
        $requested = $_SESSION['s_cust']['language'];
    } else {
        $requested = LANGUAGE;
    }

    $allowed = get_allowed_language_files();
    $key = strtolower(trim($requested));
    $filename = isset($allowed[$key]) ? $allowed[$key] : (isset($allowed[strtolower(LANGUAGE)]) ? $allowed[strtolower(LANGUAGE)] : 'english.inc.php');

    return $path . DIRECTORY_SEPARATOR . $filename;
}


// safe wrapper around PHP's native escapeshellarg()
function ibwa_escapeshellarg($str)
{
    if ($str === null || $str === '') {
        return '';
    }

    return escapeshellarg((string) $str);
}


//
// prepare external data for further using
//
function get_request_data($name, $source = 'POST')
{

    if (isset($GLOBALS['_' . $source][$name])) {
        if (is_array($GLOBALS['_' . $source][$name])) {
            return $GLOBALS['_' . $source][$name];
        }
        $data = trim($GLOBALS['_' . $source][$name]);
        if ($source == 'GET') {
            $data = urldecode($data);
        }

        return $data;
    } else {

        return null;
    }
}


//
// return the variable value if the variable is set
// or the altenative value otherwise
//
function ifsetor(&$var, &$alt = null)
{

    return isset($var) ? $var : $alt;
}


//
// return double quotes for dialect 3, an empty strings otherwise
//
function identifier_quote($dialect)
{

    return $dialect == 3 ? '"' : '';
}

//
// check whether $name is a valid unquoted Firebird SQL identifier
//
function fb_is_valid_identifier($name)
{
    if (!is_string($name) || $name === '' || strlen($name) > 63) {
        return false;
    }

    return preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $name) === 1;
}

//
// safely quote a Firebird identifier for the active dialect; returns false if invalid
//
function fb_quote_identifier($name, $dialect = null)
{
    if (!is_string($name) || $name === '' || strlen($name) > 63) {
        return false;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
        return false;
    }

    if ($dialect === null) {
        $dialect = isset($GLOBALS['s_login']['dialect']) ? (int) $GLOBALS['s_login']['dialect'] : 3;
    }

    if ((int) $dialect === 3) {
        return '"' . str_replace('"', '""', $name) . '"';
    }

    return fb_is_valid_identifier($name) ? $name : false;
}

//
// validate a table/view name against the loaded database schema ($s_tables)
//
function fb_validate_table_name($table)
{
    return is_string($table) && $table !== '' && isset($GLOBALS['s_tables']) && is_array($GLOBALS['s_tables']) && array_key_exists($table, $GLOBALS['s_tables']);
}

//
// validate a column name against the loaded fields of $table ($s_fields)
//
function fb_validate_column_name($table, $column)
{
    if (!is_string($column) || $column === '' || !isset($GLOBALS['s_fields'][$table]) || !is_array($GLOBALS['s_fields'][$table])) {
        return false;
    }

    foreach ($GLOBALS['s_fields'][$table] as $field) {
        if (isset($field['name']) && $field['name'] === $column) {
            return true;
        }
    }

    return false;
}

//
// allowlist SQL sort direction
//
function fb_sanitize_order_dir($dir)
{
    return (is_string($dir) && strtoupper(trim($dir)) === 'DESC') ? 'DESC' : 'ASC';
}

//
// strictly parse a simple primary-key equality WHERE clause:
//   [WHERE] <col> = <literal> [AND <col> = <literal> ...]
// into a parameterized SQL predicate and bind values array.
// Returns array('sql' => ..., 'params' => ...) or false if invalid/unsafe.
//
function fb_parse_simple_where($where, $allowed_columns = array(), $dialect = null)
{
    if (!is_string($where)) {
        return false;
    }

    $expr = trim($where);
    if ($expr === '') {
        return false;
    }

    if (preg_match('/^WHERE\s+/i', $expr, $m)) {
        $expr = substr($expr, strlen($m[0]));
    }

    $len = strlen($expr);
    $pos = 0;
    $clauses = array();
    $params = array();

    while ($pos < $len) {
        while ($pos < $len && ctype_space($expr[$pos])) {
            ++$pos;
        }
        if ($pos >= $len) {
            return false;
        }

        // Parse column identifier (double-quoted or bare)
        $col = '';
        if ($expr[$pos] === '"') {
            ++$pos;
            $closed = false;
            while ($pos < $len) {
                $ch = $expr[$pos];
                ++$pos;
                if ($ch === '"') {
                    if ($pos < $len && $expr[$pos] === '"') {
                        $col .= '"';
                        ++$pos;
                    } else {
                        $closed = true;
                        break;
                    }
                } else {
                    $col .= $ch;
                }
            }
            if (!$closed || $col === '') {
                return false;
            }
        } elseif (preg_match('/\G([A-Za-z_][A-Za-z0-9_$]*)/A', $expr, $m, 0, $pos)) {
            $col = $m[1];
            $pos += strlen($col);
        } else {
            return false;
        }

        if (!empty($allowed_columns)) {
            if (!in_array($col, $allowed_columns, true)) {
                return false;
            }
        } elseif (!fb_is_valid_identifier($col)) {
            return false;
        }

        $quoted_col = fb_quote_identifier($col, $dialect);
        if ($quoted_col === false) {
            return false;
        }

        // Expect '='
        while ($pos < $len && ctype_space($expr[$pos])) {
            ++$pos;
        }
        if ($pos >= $len || $expr[$pos] !== '=') {
            return false;
        }
        ++$pos;
        while ($pos < $len && ctype_space($expr[$pos])) {
            ++$pos;
        }
        if ($pos >= $len) {
            return false;
        }

        // Parse literal value (single-quoted string or numeric literal)
        if ($expr[$pos] === "'") {
            ++$pos;
            $val = '';
            $closed = false;
            while ($pos < $len) {
                $ch = $expr[$pos];
                ++$pos;
                if ($ch === "'") {
                    if ($pos < $len && $expr[$pos] === "'") {
                        $val .= "'";
                        ++$pos;
                    } else {
                        $closed = true;
                        break;
                    }
                } else {
                    $val .= $ch;
                }
            }
            if (!$closed) {
                return false;
            }
        } elseif (preg_match('/\G(-?\d+(?:\.\d+)?)/A', $expr, $m, 0, $pos)) {
            $val = $m[1];
            $pos += strlen($val);
        } else {
            return false;
        }

        $clauses[] = $quoted_col . ' = ?';
        $params[] = $val;

        while ($pos < $len && ctype_space($expr[$pos])) {
            ++$pos;
        }
        if ($pos >= $len) {
            break;
        }

        // Only allow AND between equality predicates
        if (preg_match('/\GAND\s+/Ai', $expr, $m, 0, $pos)) {
            $pos += strlen($m[0]);
        } else {
            return false;
        }
    }

    if (empty($clauses)) {
        return false;
    }

    return array('sql' => implode(' AND ', $clauses), 'params' => $params);
}


function fb_escape_string($str)
{

    return str_replace("'", "''", $str);
}

//
// Convert a string returned by Firebird into the HTML output charset (UTF-8)
//
function fb_to_html_charset($str, $fb_charset = null)
{
    if (!is_string($str) || $str === '') {
        return $str;
    }

    $target = !empty($GLOBALS['charset']) ? $GLOBALS['charset'] : 'UTF-8';
    if ($fb_charset === null) {
        $fb_charset = isset($GLOBALS['s_login']['charset']) ? $GLOBALS['s_login']['charset'] : '';
    }

    $fb_key = strtoupper(trim((string) $fb_charset));
    if ($fb_key === 'OCTETS') {
        return $str;
    }

    $src_encoding = function_exists('firebird_charset_to_php_encoding')
        ? firebird_charset_to_php_encoding($fb_key)
        : null;

    if ($src_encoding !== null) {
        if (strcasecmp($src_encoding, $target) === 0 || strcasecmp($src_encoding, 'ASCII') === 0) {
            return $str;
        }
        return convert_charset_string($str, $src_encoding, $target);
    }

    // For NONE or unset connection charset: preserve valid UTF-8, otherwise decode legacy Windows-1252
    if (strcasecmp($target, 'UTF-8') === 0) {
        $is_utf8 = function_exists('mb_check_encoding')
            ? mb_check_encoding($str, 'UTF-8')
            : (preg_match('//u', $str) === 1);
        if (!$is_utf8) {
            return convert_charset_string($str, 'Windows-1252', 'UTF-8');
        }
    }

    return $str;
}

//
// Convert a string submitted from the HTML UI (UTF-8) into the Firebird connection charset
//
function html_to_fb_charset($str, $fb_charset = null)
{
    if (!is_string($str) || $str === '') {
        return $str;
    }

    $source = !empty($GLOBALS['charset']) ? $GLOBALS['charset'] : 'UTF-8';
    if ($fb_charset === null) {
        $fb_charset = isset($GLOBALS['s_login']['charset']) ? $GLOBALS['s_login']['charset'] : '';
    }

    $target_encoding = function_exists('firebird_charset_to_php_encoding')
        ? firebird_charset_to_php_encoding($fb_charset)
        : null;

    if ($target_encoding === null || strcasecmp($target_encoding, $source) === 0 || strcasecmp($target_encoding, 'ASCII') === 0) {
        return $str;
    }

    return convert_charset_string($str, $source, $target_encoding);
}

//
// Low-level string encoding conversion using iconv or mbstring
//
function convert_charset_string($str, $from, $to)
{
    if (strcasecmp($from, $to) === 0) {
        return $str;
    }

    if (function_exists('mb_convert_encoding')) {
        $supported = array_map('strtoupper', mb_list_encodings());
        if (in_array(strtoupper($from), $supported, true) && in_array(strtoupper($to), $supported, true)) {
            $converted = @mb_convert_encoding($str, $to, $from);
            if ($converted !== false) {
                return $converted;
            }
        }
    }

    if (function_exists('iconv')) {
        $converted = @iconv($from, $to . '//TRANSLIT//IGNORE', $str);
        if ($converted === false) {
            $converted = @iconv($from, $to . '//IGNORE', $str);
        }
        if ($converted !== false) {
            return $converted;
        }
    }

    return $str;
}

//
// Convert from Firebird charset to HTML charset and escape HTML special characters
//
function fb_escape_html($str, $fb_charset = null)
{
    $converted = fb_to_html_charset((string) $str, $fb_charset);
    $encoding = !empty($GLOBALS['charset']) ? $GLOBALS['charset'] : 'UTF-8';

    return htmlspecialchars($converted, ENT_QUOTES | ENT_SUBSTITUTE, $encoding);
}

//
// Determine whether raw BLOB content looks like human-readable text rather than binary data
//
function is_text_blob_content($content)
{
    if (!is_string($content)) {
        return false;
    }
    if ($content === '') {
        return true;
    }
    // NUL bytes indicate binary content
    if (strpos($content, "\0") !== false) {
        return false;
    }
    // Reject non-whitespace ASCII control characters (0x01-0x08, 0x0B, 0x0C, 0x0E-0x1F)
    if (preg_match('/[\x01-\x08\x0B\x0C\x0E-\x1F]/', $content) === 1) {
        return false;
    }

    return true;
}

//
// Split a Firebird SQL script into individual executable statements,
// respecting SET TERM directives, quoted strings, and SQL comments.
//
function split_sql_statements($sql_script)
{
    $statements = array();
    $term = ';';
    $buffer = '';
    $len = strlen($sql_script);
    $i = 0;

    while ($i < $len) {
        // When at the start of a statement (or only comments so far), skip leading whitespace
        if ($buffer === '' || is_sql_comments_only($buffer)) {
            while ($i < $len && ctype_space($sql_script[$i])) {
                ++$i;
            }
            if ($i >= $len) {
                break;
            }

            // Check for SET TERM <new_term> <old_term> directive at statement start
            $remaining = substr($sql_script, $i);
            $term_quoted = preg_quote($term, '/');
            if (preg_match('/^SET\s+TERM\s+(\S+)\s+' . $term_quoted . '/i', $remaining, $matches)
                || preg_match('/^SET\s+TERM\s+(\S+?)' . $term_quoted . '/i', $remaining, $matches)) {
                $term = $matches[1];
                $buffer = '';
                $i += strlen($matches[0]);
                continue;
            }
        }

        $ch = $sql_script[$i];
        $next = ($i + 1 < $len) ? $sql_script[$i + 1] : '';

        // Single-line comment: -- ... \n
        if ($ch === '-' && $next === '-') {
            $newline = strpos($sql_script, "\n", $i);
            if ($newline === false) {
                $buffer .= substr($sql_script, $i);
                $i = $len;
            } else {
                $buffer .= substr($sql_script, $i, $newline - $i + 1);
                $i = $newline + 1;
            }
            continue;
        }

        // Block comment: /* ... */
        if ($ch === '/' && $next === '*') {
            $end_comment = strpos($sql_script, '*/', $i + 2);
            if ($end_comment === false) {
                $buffer .= substr($sql_script, $i);
                $i = $len;
            } else {
                $buffer .= substr($sql_script, $i, $end_comment - $i + 2);
                $i = $end_comment + 2;
            }
            continue;
        }

        // Single-quoted string literal ('...') with '' escaping
        if ($ch === "'") {
            $buffer .= $ch;
            ++$i;
            while ($i < $len) {
                $c = $sql_script[$i];
                $buffer .= $c;
                ++$i;
                if ($c === "'") {
                    if ($i < $len && $sql_script[$i] === "'") {
                        $buffer .= "'";
                        ++$i;
                    } else {
                        break;
                    }
                }
            }
            continue;
        }

        // Double-quoted identifier ("...") with "" escaping
        if ($ch === '"') {
            $buffer .= $ch;
            ++$i;
            while ($i < $len) {
                $c = $sql_script[$i];
                $buffer .= $c;
                ++$i;
                if ($c === '"') {
                    if ($i < $len && $sql_script[$i] === '"') {
                        $buffer .= '"';
                        ++$i;
                    } else {
                        break;
                    }
                }
            }
            continue;
        }

        // Check for current statement terminator
        $term_len = strlen($term);
        if ($term_len > 0 && substr($sql_script, $i, $term_len) === $term) {
            $stmt = trim($buffer);
            if ($stmt !== '' && !is_sql_comments_only($stmt)) {
                $statements[] = $stmt;
            }
            $buffer = '';
            $i += $term_len;
            continue;
        }

        $buffer .= $ch;
        ++$i;
    }

    $stmt = trim($buffer);
    if ($stmt !== '' && !is_sql_comments_only($stmt)) {
        $statements[] = $stmt;
    }

    return $statements;
}

//
// Return true if a SQL fragment contains only whitespace and comments
//
function is_sql_comments_only($sql)
{
    $stripped = preg_replace('/\/\*.*?\*\//s', '', $sql);
    $stripped = preg_replace('/--[^\r\n]*/', '', $stripped);

    return trim($stripped) === '';
}


//
// check if the $user is allowed to execute functions from the panel $pname
//
function have_panel_permissions($user, $pname, $connected = false)
{

    if ($connected && !$GLOBALS['s_connected']) {
        return false;
    }

    $is_open = false;
    foreach (panel_array_names() as $paname) {
        foreach ($GLOBALS[$paname] as $idx => $panel) {
            if (in_array($pname, $panel) && $panel[2] == 'open') {
                $is_open = true;
                break 2;
            }
        }
    }
    if (!$is_open) {
        return false;
    }

    if (in_array($pname, $GLOBALS['HIDE_PANELS']) &&
        ($user != 'SYSDBA' || SYSDBA_GET_ALL == false)
    ) {

        return false;
    }

    return true;
}
