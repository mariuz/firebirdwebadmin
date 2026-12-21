<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use FirebirdWebAdmin\Security\RedirectValidator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PanelController
{
    public function toggle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $root = dirname(__DIR__, 2);
        require_once $root . '/inc/configuration.inc.php';
        require_once $root . '/inc/functions.inc.php';
        require_once $root . '/inc/session.inc.php';

        localize_session_vars();

        $query = $request->getQueryParams();
        $p = isset($query['p']) ? (string) $query['p'] : '';
        $d = isset($query['d']) ? (string) $query['d'] : '';
        $sPage = isset($_SESSION['s_page']) ? (string) $_SESSION['s_page'] : '';

        if ($p !== '' && $d !== '' && $sPage !== '') {
            $pvar = 's_' . strtolower($sPage) . '_panels';
            if (
                in_array($pvar, panel_array_names(), true)
                && ctype_digit($p)
                && isset($GLOBALS[$pvar][(int) $p])
                && ($d === 'open' || $d === 'close')
            ) {
                $GLOBALS[$pvar][(int) $p][2] = $d;
            }

            if (PHP_SAPI !== 'cli' && isset($GLOBALS['s_cust']) && is_array($GLOBALS['s_cust'])) {
                set_customize_cookie($GLOBALS['s_cust']);
            }

            globalize_session_vars();
        }

        $referer = isset($GLOBALS['s_referer']) && is_string($GLOBALS['s_referer']) ? $GLOBALS['s_referer'] : 'database.php';
        $hostHeader = $request->getHeaderLine('Host');
        $target = RedirectValidator::safeTarget($referer, $hostHeader !== '' ? $hostHeader : null, 'database.php');

        return $response
            ->withStatus(302)
            ->withHeader('Location', $target);
    }
}
