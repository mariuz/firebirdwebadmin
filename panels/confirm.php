<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
// Compatibility wrapper delegating confirmation panels to Twig 3 (templates/panels/confirm.html.twig)

echo \FirebirdWebAdmin\View\PanelRenderer::renderConfirm(
    isset($subject) ? (string) $subject : '',
    isset($instance) ? (string) $instance : '',
    get_defined_vars()
);
