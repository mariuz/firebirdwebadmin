<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class SqlGuard
{
    /**
     * Check whether a SQL statement matches any entry in $disabledList,
     * stripping SQL comments and normalizing whitespace first.
     *
     * @param array<int, string> $disabledList
     */
    public static function findDisabledCommand(mixed $sqlCmd, array $disabledList): string|false
    {
        if ($disabledList === [] || !is_string($sqlCmd)) {
            return false;
        }

        $clean = (string) preg_replace('/\/\*.*?\*\//s', ' ', $sqlCmd);
        $clean = (string) preg_replace('/--[^\r\n]*/', ' ', $clean);
        $clean = trim((string) preg_replace('/\s+/', ' ', $clean));

        foreach ($disabledList as $disable) {
            $normDisable = trim((string) preg_replace('/\s+/', ' ', (string) $disable));
            if ($normDisable === '') {
                continue;
            }
            $pattern = '/^' . preg_quote($normDisable, '/') . '(?:\b|\s|$)/i';
            if (preg_match($pattern, $clean) === 1) {
                return (string) $disable;
            }
        }

        return false;
    }
}
