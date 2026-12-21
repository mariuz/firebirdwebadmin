<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
    require_once './inc/script_start.inc.php';
 ?>
<!-- Fixed navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="database.php">FirebirdWebAdmin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div id="navbar" class="collapse navbar-collapse">
            <?php echo get_tabmenu_top_fixed($s_page); ?>

            <?php if ($s_connected == true) { ?>
            <ul class="navbar-nav ms-auto navbar-right">
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false"><?php echo htmlspecialchars((string) $s_login['user'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if (!empty($s_login['role'])) { ?>
                        <li><h6 class="dropdown-header"><?php echo $db_strings['Role']; ?>:</h6></li>
                        <li><span class="dropdown-item-text"><?php echo htmlspecialchars((string) $s_login['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></li>
                        <?php } ?>

                        <li><h6 class="dropdown-header"><?php echo $db_strings['Host']; ?>:</h6></li>
                        <li><span class="dropdown-item-text"><?php echo htmlspecialchars((string) $s_login['host'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></li>

                        <li><h6 class="dropdown-header"><?php echo $db_strings['Database']; ?>:</h6></li>
                        <li><span class="dropdown-item-text"><?php echo htmlspecialchars((string) $s_login['database'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></li>

                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo url_session('logout.php?csrf='.urlencode(csrf_token())); ?>"><?php echo $button_strings['Logout']; ?></a></li>
                    </ul>
                </li>
            </ul>
            <?php } ?>
        </div>
        <!--/.nav-collapse -->
    </div>
</nav>