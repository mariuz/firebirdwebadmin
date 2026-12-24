<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Pure Firebird administration service helpers: backup path sanitization,
 * bitflag computation for gbak backup/restore, and fb_lock_print output parsing.
 */
final class AdminServiceHelper
{
    public static function backupFilename(string $name, string $backupDir = ''): string
    {
        if ($backupDir !== '') {
            return rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . basename($name);
        }

        return $name;
    }

    public static function databasePath(string $host, string $database): string
    {
        return $host !== '' ? $host . ':' . $database : $database;
    }

    /**
     * Compute gbak backup bitmask from boolean settings and flag map.
     *
     * @param array<string, mixed> $settings
     * @param array<string, int>   $flagMap
     */
    public static function computeBackupFlags(array $settings, array $flagMap): int
    {
        $flags = 0;
        foreach ($flagMap as $key => $bit) {
            if (!empty($settings[$key])) {
                $flags |= $bit;
            }
        }

        return $flags;
    }

    /**
     * Compute gbak restore bitmask from boolean settings, flag map, and replace/create flags.
     *
     * @param array<string, mixed> $settings
     * @param array<string, int>   $flagMap
     */
    public static function computeRestoreFlags(
        array $settings,
        array $flagMap,
        int $replaceFlag,
        int $createFlag
    ): int {
        $flags = self::computeBackupFlags($settings, $flagMap);
        $flags |= !empty($settings['overwrite']) ? $replaceFlag : $createFlag;

        return $flags;
    }

    /**
     * Format the LOCK_HEADER block from fb_lock_print -o output with HTML escaping.
     *
     * @param list<string> $lines
     */
    public static function parseLockHeader(array $lines): string
    {
        $html = '';
        foreach ($lines as $idx => $line) {
            if ($idx === 0) {
                continue;
            }
            if (trim($line) === '') {
                break;
            }
            $html .= htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "<br>\n";
        }

        return $html;
    }

    /**
     * Parse fb_lock_print -i tabular server statistics output.
     *
     * @param list<string> $lines
     * @return array{names: list<string>, last: list<string>, avg: list<string>}|null
     */
    public static function parseLockStats(array $lines): ?array
    {
        if (count($lines) <= 3) {
            return null;
        }

        $names = preg_split('/[\s,]+/', $lines[0]);
        $last = preg_split('/[\s,]+/', $lines[1]);
        $avg = preg_split('/[\s,]+/', $lines[3]);

        return [
            'names' => is_array($names) ? array_values($names) : [],
            'last' => is_array($last) ? array_values($last) : [],
            'avg' => is_array($avg) ? array_values($avg) : [],
        ];
    }
}
