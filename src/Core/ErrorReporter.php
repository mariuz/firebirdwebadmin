<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

/**
 * Classifies and formats PHP runtime errors for logging and escaped UI alerts.
 */
final class ErrorReporter
{
    public static function shouldIgnore(int $errno, string $errmsg, int $errorReporting): bool
    {
        if (stripos($errmsg, 'ibase') !== false) {
            return true;
        }

        return ($errorReporting & $errno) === 0;
    }

    public static function formatLogMessage(int $errno, string $errmsg, string $file, int $line): string
    {
        return sprintf('PHP Error [%d]: %s in %s on line %d', $errno, $errmsg, $file, $line);
    }

    public static function formatAlertLine(int $errno, string $errmsg, string $file, int $line): string
    {
        $safeMsg = htmlspecialchars($errmsg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeFile = htmlspecialchars($file, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        if ((E_ERROR & $errno) !== 0) {
            return "{$safeMsg}<br>\nin file: {$safeFile}, line {$line}<br>\n";
        }

        return "php: {$safeMsg}<br>\nin file: {$safeFile}, line {$line}<br>\n";
    }

    public static function isFatalError(int $errno): bool
    {
        return (E_ERROR & $errno) !== 0;
    }
}
