<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/configuration.inc.php';

\FirebirdWebAdmin\AppFactory::create()->run();
