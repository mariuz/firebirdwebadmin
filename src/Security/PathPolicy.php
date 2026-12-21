<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class PathPolicy
{
    /**
     * @param array<int, string> $allowedHosts
     */
    public static function isAllowedHost(mixed $host, array $allowedHosts): bool
    {
        if ($allowedHosts === []) {
            return true;
        }

        $normalized = strtolower(trim((string) $host));
        foreach ($allowedHosts as $allowed) {
            if ($normalized === strtolower(trim((string) $allowed))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, string> $allowedFiles
     * @param array<int, string> $allowedDirs
     */
    public static function isAllowedDb(mixed $filename, array $allowedFiles = [], array $allowedDirs = []): bool
    {
        if (!is_string($filename) || $filename === '' || str_contains($filename, "\0")) {
            return false;
        }

        $isWin = stripos(PHP_OS_FAMILY, 'Win') === 0;
        $cmp = $isWin ? 'strcasecmp' : 'strcmp';

        $resolved = @realpath($filename);
        if ($resolved === false) {
            $parent = @realpath(dirname($filename));
            $base = basename($filename);
            if (
                $parent !== false
                && $base !== ''
                && $base !== '.'
                && $base !== '..'
                && !preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $filename)
            ) {
                $resolved = rtrim($parent, '/\\') . DIRECTORY_SEPARATOR . $base;
            }
        }

        if ($allowedFiles !== []) {
            foreach ($allowedFiles as $file) {
                if ($cmp($filename, $file) === 0) {
                    return true;
                }
                $allowedReal = @realpath($file);
                if ($resolved !== false && $allowedReal !== false && $cmp($resolved, $allowedReal) === 0) {
                    return true;
                }
            }
            return false;
        }

        if ($allowedDirs !== []) {
            if (preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $filename)) {
                return false;
            }
            $targetDir = ($resolved !== false) ? dirname($resolved) : rtrim(dirname($filename), '/\\');
            foreach ($allowedDirs as $dir) {
                $allowedDir = @realpath($dir);
                if ($allowedDir === false) {
                    $allowedDir = rtrim($dir, '/\\');
                }
                $allowedDir = rtrim($allowedDir, '/\\');
                if ($cmp($targetDir, $allowedDir) === 0) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    public static function sanitizeExportFilename(mixed $filename): string
    {
        $name = basename(str_replace(["\r", "\n", "\0", '\\'], '', (string) $filename));
        $name = (string) preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
        $name = ltrim($name, '.');

        return ($name !== '') ? $name : 'export.dat';
    }
}
