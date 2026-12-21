<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

final class CsvSanitizer
{
    /**
     * Neutralize spreadsheet formula injection for non-numeric CSV cells (CWE-1236).
     */
    public static function sanitizeFormula(mixed $value): string
    {
        $str = (string) $value;
        if ($str === '' || is_numeric($str)) {
            return $str;
        }

        $first = $str[0];
        if ($first === '=' || $first === '+' || $first === '-' || $first === '@' || $first === "\t" || $first === "\r") {
            return "'" . $str;
        }

        return $str;
    }
}
