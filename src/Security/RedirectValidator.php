<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class RedirectValidator
{
    /**
     * Validate a referer/redirect URL to prevent header injection (CWE-113)
     * and open redirects (CWE-601), including protocol-relative // URLs.
     */
    public static function safeTarget(?string $referer, ?string $currentHostHeader = null, string $fallback = 'database.php'): string
    {
        if ($referer === null || $referer === '') {
            return $fallback;
        }

        $clean = trim(str_replace(["\r", "\n", "\0"], '', $referer));
        if ($clean === '') {
            return $fallback;
        }

        $scheme = parse_url($clean, PHP_URL_SCHEME);
        $host = parse_url($clean, PHP_URL_HOST);

        if (filter_var($clean, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true)) {
            $currentHost = ($currentHostHeader !== null && $currentHostHeader !== '')
                ? parse_url('http://' . $currentHostHeader, PHP_URL_HOST)
                : null;
            if ($host !== null && $currentHost !== null && strcasecmp((string) $host, (string) $currentHost) === 0) {
                return $clean;
            }
            return $fallback;
        }

        if (preg_match('#^/(?!/|\\\\)#', $clean) === 1) {
            return $clean;
        }

        // Allow simple relative script filenames like "sql.php", "database.php?a=1", or "data.php#dt_export"
        if (preg_match('/^[A-Za-z0-9._-]+\.php(?:\?[^\s#]*)?(?:#[A-Za-z0-9_-]+)?$/', $clean) === 1) {
            return $clean;
        }

        return $fallback;
    }
}
