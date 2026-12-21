<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

final class FirebirdConnection
{
    public static function buildDsn(string $database, string $host = ''): string
    {
        return $host === '' ? $database : ($host . ':' . $database);
    }

    public static function isExtensionLoaded(): bool
    {
        return extension_loaded('interbase') || extension_loaded('firebird');
    }

    public static function connect(
        string $database,
        string $user,
        string $password,
        string $charset = '',
        int $cache = 0,
        int $dialect = 3,
        string $role = '',
        string $host = '',
    ): mixed {
        if (!function_exists('fbird_connect')) {
            return false;
        }

        $dsn = self::buildDsn($database, $host);
        if ($role === '') {
            return @fbird_connect($dsn, $user, $password, $charset, $cache, $dialect);
        }

        return @fbird_connect($dsn, $user, $password, $charset, $cache, $dialect, $role);
    }

    public static function close(mixed $handle): void
    {
        if (is_resource($handle) && function_exists('fbird_close')) {
            fbird_close($handle);
        }
    }
}
