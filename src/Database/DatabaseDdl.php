<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure Firebird database login parsing, CREATE DATABASE DDL building,
 * and allowed database file discovery helpers.
 */
final class DatabaseDdl
{
    /**
     * Build a candidate login array from POST data without overwriting masked passwords.
     *
     * @param array<string, mixed> $currentLogin
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    public static function parseLoginAttempt(array $currentLogin, array $post): array
    {
        $attempt = $currentLogin;
        $attempt['database'] = is_scalar($post['db_login_database'] ?? null) ? (string) $post['db_login_database'] : '';
        $attempt['user'] = strtoupper(is_scalar($post['db_login_user'] ?? null) ? (string) $post['db_login_user'] : '');
        $attempt['host'] = is_scalar($post['db_login_host'] ?? null) ? (string) $post['db_login_host'] : '';

        $pw = is_scalar($post['db_login_password'] ?? null) ? (string) $post['db_login_password'] : '';
        if ($pw !== '' && strspn($pw, '*') !== strlen($pw)) {
            $attempt['password'] = $pw;
        }

        $attempt['role'] = !empty($post['db_login_role']) && is_scalar($post['db_login_role']) ? (string) $post['db_login_role'] : '';
        $rawCache = !empty($post['db_login_cache']) && is_numeric($post['db_login_cache']) ? (int) $post['db_login_cache'] : '';
        if (is_int($rawCache) && $rawCache < 10) {
            $rawCache = 10;
        }
        $attempt['cache'] = $rawCache;
        $attempt['charset'] = !empty($post['db_login_charset']) && is_scalar($post['db_login_charset']) ? (string) $post['db_login_charset'] : '';
        $attempt['dialect'] = !empty($post['db_login_dialect']) && is_scalar($post['db_login_dialect']) ? (string) $post['db_login_dialect'] : '';
        $attempt['server'] = !empty($post['db_login_server']) && is_scalar($post['db_login_server']) ? (string) $post['db_login_server'] : '';

        return $attempt;
    }

    /**
     * Validate parameters and build a CREATE DATABASE SQL statement for isql.
     *
     * @param list<int>    $allowedPageSizes
     * @param list<string> $allowedCharsets
     * @return array{sql: ?string, error: ?string}
     */
    public static function buildCreateDatabase(
        string $database,
        string $host,
        string $user,
        string $password,
        int $pageSize,
        string $charset,
        array $allowedPageSizes,
        array $allowedCharsets
    ): array {
        if (
            preg_match('/[\r\n\0;]/', $database) === 1
            || preg_match('/[\r\n\0;]/', $host) === 1
            || preg_match('/[\r\n\0;]/', $user) === 1
            || preg_match('/[\r\n\0]/', $password) === 1
        ) {
            return ['sql' => null, 'error' => 'Invalid characters in database creation parameters.'];
        }

        $dbStr = AdminServiceHelper::databasePath($host, $database);
        $sql = "CREATE DATABASE '" . Identifiers::escapeString($dbStr) . "'";

        if ($user !== '') {
            $sql .= " USER '" . Identifiers::escapeString($user) . "'";
            if ($password !== '') {
                $sql .= " PASSWORD '" . Identifiers::escapeString($password) . "'";
            }
        }

        if (in_array($pageSize, $allowedPageSizes, true) && $pageSize !== 4096) {
            $sql .= ' PAGE_SIZE = ' . $pageSize;
        }

        if ($charset !== 'NONE' && in_array($charset, $allowedCharsets, true)) {
            $sql .= ' DEFAULT CHARACTER SET ' . $charset;
        }

        return ['sql' => $sql . ';', 'error' => null];
    }

    /**
     * Collect sorted accessible database paths from $ALLOWED_FILES or $ALLOWED_DIRS,
     * skipping dot-entries (., ..) and non-files when scanning directories.
     *
     * @param list<string> $allowedFiles
     * @param list<string> $allowedDirs
     * @return array{files: list<string>, unreadableDirs: list<string>}
     */
    public static function discoverDatabaseFiles(array $allowedFiles, array $allowedDirs): array
    {
        $dbfiles = [];
        $unreadableDirs = [];

        if ($allowedFiles !== []) {
            foreach ($allowedFiles as $file) {
                if ((!str_contains($file, '/') && !str_contains($file, '\\')) || is_file($file)) {
                    $dbfiles[] = $file;
                }
            }
        } elseif ($allowedDirs !== []) {
            foreach ($allowedDirs as $dir) {
                if (!@is_readable($dir) || !is_dir($dir)) {
                    $unreadableDirs[] = $dir;
                    continue;
                }
                $prefix = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR;
                $entries = @scandir($dir);
                if (!is_array($entries)) {
                    continue;
                }
                foreach ($entries as $filename) {
                    if ($filename === '.' || $filename === '..') {
                        continue;
                    }
                    $fullPath = $prefix . $filename;
                    if (is_file($fullPath)) {
                        $dbfiles[] = $fullPath;
                    }
                }
            }
        }

        sort($dbfiles);

        return ['files' => $dbfiles, 'unreadableDirs' => $unreadableDirs];
    }
}
