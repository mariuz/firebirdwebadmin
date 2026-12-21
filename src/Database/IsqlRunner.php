<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\ProcessRunner;

/**
 * Executes SQL scripts and metadata extraction via the Firebird isql-fb binary
 * without shell interpolation or CLI password exposure.
 */
final class IsqlRunner
{
    /**
     * Execute a SQL script through isql-fb using a private 0600 temporary file.
     *
     * @return array{0: list<string>, 1: string}
     */
    public static function execute(
        string $sql,
        ?string $user,
        ?string $password,
        ?string $database,
        ?string $host,
        string $binPath,
        string $tmpPath,
        bool $debugFiles = false,
        string $badBinPathFmt = 'Unable to find the command %s !',
        string $noDirWarning = 'Cannot access binary directory',
        bool $debugCommands = false,
    ): array {
        $sqlFile = ProcessRunner::buildSqlFile($sql, $tmpPath);
        $args = ['-m', '-i', $sqlFile];

        $dsn = FirebirdConnection::buildDsn($database ?? '', $host ?? '');
        if ($dsn !== '') {
            $args[] = $dsn;
        }

        [$execArgs, $env] = ProcessRunner::buildIsqlExecSpec($args, $user, $password);

        try {
            return ProcessRunner::run(
                'isql-fb',
                $execArgs,
                $binPath,
                false,
                $env,
                $badBinPathFmt,
                $noDirWarning,
                $debugCommands
            );
        } finally {
            if (!$debugFiles && is_file($sqlFile)) {
                @unlink($sqlFile);
            }
        }
    }

    /**
     * Extract full database DDL metadata via `isql-fb -m -x`.
     *
     * @return array{0: list<string>, 1: string}
     */
    public static function getMetadata(
        ?string $user,
        ?string $password,
        ?string $database,
        ?string $host,
        string $binPath,
        string $badBinPathFmt = 'Unable to find the command %s !',
        string $noDirWarning = 'Cannot access binary directory',
        bool $debugCommands = false,
    ): array {
        $dsn = FirebirdConnection::buildDsn($database ?? '', $host ?? '');
        $args = ['-m', '-x'];
        if ($dsn !== '') {
            $args[] = $dsn;
        }

        [$execArgs, $env] = ProcessRunner::buildIsqlExecSpec($args, $user, $password);

        return ProcessRunner::run(
            'isql-fb',
            $execArgs,
            $binPath,
            false,
            $env,
            $badBinPathFmt,
            $noDirWarning,
            $debugCommands
        );
    }
}
