<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use FirebirdWebAdmin\Database\Charset;
use Twig\Environment;

final class PageRenderer
{
    /**
     * Collect structured alert cards from legacy globals for templates/partials/alerts.html.twig.
     *
     * @param array<string, mixed> $state
     * @return list<array{type: string, title: string, body: string, raw: bool}>
     */
    public static function buildAlerts(array $state): array
    {
        $info = is_array($state['info_strings'] ?? null) ? $state['info_strings'] : [];
        $page = (string) ($state['s_page'] ?? '');
        $alerts = [];

        $binaryOutput = $state['binary_output'] ?? null;
        if (
            is_array($binaryOutput)
            && count($binaryOutput) > 0
            && $page !== 'SQL'
            && !str_contains('Use CONNECT or CREATE DATABASE to specify a database', (string) ($binaryOutput[0] ?? ''))
        ) {
            $lines = array_map(static fn (mixed $line): string => (string) Charset::toHtml((string) $line), $binaryOutput);
            $alerts[] = [
                'type' => 'info',
                'title' => (string) ($info['ExtResult'] ?? 'Result'),
                'body' => implode("\n", $lines),
                'raw' => false,
            ];
        }

        $fbError = (string) ($state['fb_error'] ?? '');
        if ($fbError !== '') {
            $alerts[] = [
                'type' => 'danger',
                'title' => (string) ($info['FBError'] ?? 'Firebird Error'),
                'body' => (string) Charset::toHtml($fbError),
                'raw' => false,
            ];
        }

        $binaryError = (string) ($state['binary_error'] ?? '');
        if ($binaryError !== '') {
            $alerts[] = [
                'type' => 'danger',
                'title' => (string) ($info['ExtError'] ?? 'Error from extern command'),
                'body' => (string) Charset::toHtml($binaryError),
                'raw' => false,
            ];
        }

        $error = (string) ($state['error'] ?? '');
        if ($error !== '') {
            $alerts[] = [
                'type' => 'danger',
                'title' => (string) ($info['Error'] ?? 'Error'),
                'body' => $error,
                'raw' => true,
            ];
        }

        $phpError = (string) ($state['php_error'] ?? '');
        if ($phpError !== '') {
            $alerts[] = [
                'type' => 'danger',
                'title' => (string) ($info['PHPError'] ?? 'PHP Error'),
                'body' => $phpError,
                'raw' => false,
            ];
        }

        $warning = (string) ($state['warning'] ?? '');
        if ($warning !== '') {
            $alerts[] = [
                'type' => 'warning',
                'title' => (string) ($info['Warning'] ?? 'Warning'),
                'body' => $warning,
                'raw' => true,
            ];
        }

        $message = (string) ($state['message'] ?? '');
        if ($message !== '') {
            $alerts[] = [
                'type' => 'info',
                'title' => (string) ($info['Message'] ?? 'Message'),
                'body' => $message,
                'raw' => true,
            ];
        }

        $externcmd = (string) ($state['externcmd'] ?? '');
        if ($externcmd !== '') {
            $alerts[] = [
                'type' => 'info',
                'title' => (string) ($info['ComCall'] ?? 'Command'),
                'body' => $externcmd,
                'raw' => true,
            ];
        }

        $debug = $state['debug'] ?? [];
        if (defined('DEBUG') && DEBUG === true && is_array($debug) && count($debug) > 0) {
            $alerts[] = [
                'type' => 'info',
                'title' => (string) ($info['Debug'] ?? 'Debug'),
                'body' => implode("<br>\n", $debug),
                'raw' => true,
            ];
        }

        return $alerts;
    }

    /**
     * Build navigation items matching active session panel visibility.
     *
     * @param array<string, string> $menuStrings
     * @return list<array{key: string, label: string, href: string}>
     */
    public static function buildNavItems(array $menuStrings): array
    {
        $entries = [
            'Database' => 'database.php',
            'Tables' => 'tables.php',
            'Accessories' => 'accessories.php',
            'SQL' => 'sql.php',
            'Data' => 'data.php',
            'Users' => 'user.php',
            'Admin' => 'admin.php',
        ];

        $items = [];
        foreach ($entries as $key => $script) {
            $sessionKey = 's_' . strtolower($key) . '_panels';
            $pCount = (isset($_SESSION[$sessionKey]) && is_array($_SESSION[$sessionKey]))
                ? count($_SESSION[$sessionKey])
                : 0;
            if ($pCount === 1) {
                continue;
            }
            $items[] = [
                'key' => $key,
                'label' => $menuStrings[$key] ?? $key,
                'href' => function_exists('url_session') ? url_session($script, false) : $script,
            ];
        }

        return $items;
    }

    /**
     * Render a full FirebirdWebAdmin page via Twig 3.
     *
     * @param array<string, mixed> $context
     */
    public static function render(array $context, ?Environment $twig = null): string
    {
        $env = $twig ?? TwigFactory::create();

        return $env->render('page.html.twig', $context);
    }
}
