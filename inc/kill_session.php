<?php

require 'configuration.inc.php';

if (!defined('DEBUG') || DEBUG !== true) {
    http_response_code(403);
    exit('Forbidden');
}

require 'functions.inc.php';

fbwa_start_session();

$req_token = isset($_GET['csrf']) ? $_GET['csrf'] : (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
if (!verify_csrf_token($req_token)) {
    http_response_code(403);
    exit('Invalid or missing CSRF token');
}

$_SESSION = array();
session_destroy();

header('Location: ../database.php');
exit;
