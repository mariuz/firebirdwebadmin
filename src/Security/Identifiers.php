<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class Identifiers
{
    public static function isValid(mixed $name): bool
    {
        if (!is_string($name) || $name === '' || strlen($name) > 63) {
            return false;
        }

        return preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $name) === 1;
    }

    public static function quote(mixed $name, int $dialect = 3): string|false
    {
        if (!is_string($name) || $name === '' || strlen($name) > 63) {
            return false;
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            return false;
        }

        if ($dialect === 3) {
            return '"' . str_replace('"', '""', $name) . '"';
        }

        return self::isValid($name) ? $name : false;
    }

    public static function sanitizeOrderDir(mixed $dir): string
    {
        return (is_string($dir) && strtoupper(trim($dir)) === 'DESC') ? 'DESC' : 'ASC';
    }

    public static function escapeString(string $value): string
    {
        return str_replace("'", "''", $value);
    }
}
