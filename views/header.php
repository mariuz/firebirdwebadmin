<?php if (!defined('VERSION')) { http_response_code(403); exit; } ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="<?php echo htmlspecialchars(isset($GLOBALS['charset']) ? $GLOBALS['charset'] : 'UTF-8', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></title>

    <link href="./assets/lib/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/lib/bootstrap/css/bootstrap-theme.min.css">
    <link rel="stylesheet" href="./assets/lib/codemirror/codemirror.min.css">
    <link rel="stylesheet" href="./assets/lib/codemirror/addon/hint/show-hint.min.css">

    <link rel="stylesheet" href="./assets/css/main.css">
</head>
<body>
<?php require_once 'menu.php'; ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">

		<?php include './panels/info.php'; ?>