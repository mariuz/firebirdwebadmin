<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use FirebirdWebAdmin\Core\LanguageRegistry;
use FirebirdWebAdmin\Security\RedirectValidator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SettingsController
{
    public function update(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $root = dirname(__DIR__, 2);
        require_once $root . '/inc/configuration.inc.php';
        if (isset($HIDE_PANELS) && is_array($HIDE_PANELS)) {
            $GLOBALS['HIDE_PANELS'] = $HIDE_PANELS;
        }
        require_once $root . '/inc/functions.inc.php';
        require_once $root . '/inc/session.inc.php';

        $defaultLang = defined('LANGUAGE') ? (string) LANGUAGE : 'english';
        $currentLang = isset($_SESSION['s_cust']['language']) && is_string($_SESSION['s_cust']['language'])
            ? $_SESSION['s_cust']['language']
            : $defaultLang;
        require LanguageRegistry::resolvePath($root . '/lang', $currentLang, $defaultLang);
        if (isset($ptitle_strings)) {
            $GLOBALS['ptitle_strings'] = $ptitle_strings;
        }
        if (isset($usr_strings)) {
            $GLOBALS['usr_strings'] = $usr_strings;
        }
        if (isset($adm_strings)) {
            $GLOBALS['adm_strings'] = $adm_strings;
        }

        if (!isset($_SESSION['s_init'])) {
            initialize_session();
        } else {
            localize_session_vars();
        }

        $body = $request->getParsedBody();
        $post = is_array($body) ? $body : [];
        $settingsChanged = false;
        $oldSettings = $GLOBALS['s_cust'] ?? get_customize_defaults();

        if (isset($post['usr_cust_save'])) {
            $GLOBALS['s_cust']['language'] = LanguageRegistry::sanitize($post['usr_cust_language'] ?? '', $defaultLang);
            $yesLabel = isset($usr_strings['Yes']) ? (string) $usr_strings['Yes'] : 'Yes';
            $GLOBALS['s_cust']['askdel'] = (($post['usr_cust_askdel'] ?? '') === $yesLabel) ? 1 : 0;
            $settingsChanged = true;
        } elseif (isset($post['usr_cust_defaults'])) {
            $GLOBALS['s_cust'] = get_customize_defaults($GLOBALS['s_useragent'] ?? null);
            $settingsChanged = true;
        }

        if ($settingsChanged) {
            if (($oldSettings['language'] ?? '') !== ($GLOBALS['s_cust']['language'] ?? '')) {
                include LanguageRegistry::resolvePath($root . '/lang', $GLOBALS['s_cust']['language'], $defaultLang);
                if (isset($ptitle_strings)) {
                    $GLOBALS['ptitle_strings'] = $ptitle_strings;
                }
                if (isset($usr_strings)) {
                    $GLOBALS['usr_strings'] = $usr_strings;
                }
                if (isset($adm_strings)) {
                    $GLOBALS['adm_strings'] = $adm_strings;
                }
                if (function_exists('fix_language')) {
                    fix_language();
                }
            }

            if (PHP_SAPI !== 'cli') {
                set_customize_cookie($GLOBALS['s_cust']);
            }
            $GLOBALS['s_stylesheet_etag'] = '';
        }

        globalize_session_vars();

        $referer = $request->getHeaderLine('Referer');
        $hostHeader = $request->getHeaderLine('Host');
        $target = RedirectValidator::safeTarget($referer !== '' ? $referer : null, $hostHeader !== '' ? $hostHeader : null, 'database.php');

        return $response
            ->withStatus(302)
            ->withHeader('Location', $target);
    }
}
