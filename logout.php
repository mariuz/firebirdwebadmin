<?php
require_once './inc/script_start.inc.php';

$req_token = ($_SERVER['REQUEST_METHOD'] === 'POST')
    ? (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')
    : (isset($_GET['csrf']) ? $_GET['csrf'] : '');

if (!verify_csrf_token($req_token)) {
    http_response_code(403);
    die('Invalid or missing CSRF token');
}

if (!empty($dbhandle) && is_resource($dbhandle)) {
    fbird_close($dbhandle);
}

remove_edit_panels();
cleanup_session();
$s_login['password'] = '';
$s_connected = false;

$_SESSION = array();
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', array(
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => isset($params['samesite']) ? $params['samesite'] : 'Lax',
    ));
}
session_destroy();

header('Location: database.php');
exit;
