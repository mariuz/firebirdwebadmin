<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class ProcessRunner
{
    public static function buildSqlFile(string $sql, string $tmpPath): string
    {
        $sql = str_replace("\r\n", "\n", $sql) . "\n";
        $tmpDir = rtrim($tmpPath, '/\\');
        $tmpName = @tempnam($tmpDir, 'fbwa_');
        if ($tmpName === false) {
            $tmpName = $tmpPath . bin2hex(random_bytes(16)) . '.sql';
        }

        if ($fp = fopen($tmpName, 'wb')) {
            @chmod($tmpName, 0600);
            fwrite($fp, $sql);
            fclose($fp);
        }

        return $tmpName;
    }

    /**
     * @param list<string> $args
     * @return array{0: list<string>, 1: array<string, string>}
     */
    public static function buildIsqlExecSpec(array $args, ?string $user = null, ?string $password = null): array
    {
        $env = [];
        if ($user !== null && $user !== '' && !getenv('ISC_USER')) {
            $env['ISC_USER'] = $user;
        }
        if ($password !== null && $password !== '' && !getenv('ISC_PASSWORD')) {
            $env['ISC_PASSWORD'] = $password;
        }

        return [$args, $env];
    }

    /**
     * Execute a binary under $binPath without invoking a shell (CWE-78).
     *
     * @param mixed $parameters
     * @param array<string, string> $env
     * @return array{0: list<string>, 1: string}
     */
    public static function run(
        mixed $cmd,
        mixed $parameters,
        string $binPath,
        bool $stderr = false,
        array $env = [],
        string $badBinPathFmt = 'Unable to find the command %s !',
        string $noDirWarning = 'Cannot access binary directory',
        bool $debugCommands = false,
    ): array {
        $cleanBadBin = strip_tags($badBinPathFmt);
        if (!is_string($cmd) || preg_match('/^[a-zA-Z0-9._-]+$/', $cmd) !== 1) {
            return [[], sprintf($cleanBadBin, $binPath . (string) $cmd)];
        }

        $isWindows = stripos(PHP_OS_FAMILY, 'Win') === 0;
        $exePath = $binPath . $cmd . ($isWindows ? '.exe' : '');
        if (!is_file($exePath)) {
            if ($isWindows || !is_file($binPath . $cmd)) {
                return [[], sprintf($cleanBadBin, $binPath . $cmd)];
            }
            $exePath = $binPath . $cmd;
        }

        if (!is_array($parameters)) {
            return [[], 'Invalid command arguments'];
        }

        $cmdArray = [$exePath];
        foreach ($parameters as $arg) {
            $cmdArray[] = (string) $arg;
        }

        if ($debugCommands) {
            $displayCmd = htmlspecialchars(implode(' ', $cmdArray), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $GLOBALS['externcmd'] = (!empty($GLOBALS['externcmd']) ? $GLOBALS['externcmd'] . '<br>' : '') . $displayCmd;
        }

        if (!is_dir($binPath)) {
            return [[], $noDirWarning];
        }

        $procEnv = null;
        if ($env !== []) {
            $baseEnv = getenv();
            $procEnv = is_array($baseEnv) ? array_merge($baseEnv, $env) : $env;
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($cmdArray, $descriptors, $pipes, $binPath, $procEnv);
        if (!is_resource($process)) {
            return [[], $binPath . $cmd . ' could not be executed'];
        }

        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderrOut = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $retval = proc_close($process);

        $combined = ($stderr && $stderrOut !== '') ? ($stdout . $stderrOut) : $stdout;
        $output = ($combined === '') ? [] : preg_split('/\r\n|\r|\n/', rtrim($combined, "\r\n"));
        $err = ($retval !== 0 && $retval !== 1) ? ($binPath . $cmd . ' returned error code ' . $retval) : '';

        return [is_array($output) ? $output : [], $err];
    }
}
