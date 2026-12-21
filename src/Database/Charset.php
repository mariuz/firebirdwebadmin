<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

final class Charset
{
    public static function toHtml(mixed $str, ?string $fbCharset = null, string $target = 'UTF-8'): mixed
    {
        if (!is_string($str) || $str === '') {
            return $str;
        }

        $fbKey = strtoupper(trim((string) $fbCharset));
        if ($fbKey === 'OCTETS') {
            return $str;
        }

        $srcEncoding = function_exists('firebird_charset_to_php_encoding')
            ? firebird_charset_to_php_encoding($fbKey)
            : null;

        if ($srcEncoding !== null) {
            if (strcasecmp($srcEncoding, $target) === 0 || strcasecmp($srcEncoding, 'ASCII') === 0) {
                return $str;
            }
            return self::convert($str, $srcEncoding, $target);
        }

        if (strcasecmp($target, 'UTF-8') === 0) {
            $isUtf8 = function_exists('mb_check_encoding')
                ? mb_check_encoding($str, 'UTF-8')
                : (preg_match('//u', $str) === 1);
            if (!$isUtf8) {
                return self::convert($str, 'Windows-1252', 'UTF-8');
            }
        }

        return $str;
    }

    public static function fromHtml(mixed $str, ?string $fbCharset = null, string $source = 'UTF-8'): mixed
    {
        if (!is_string($str) || $str === '') {
            return $str;
        }

        $targetEncoding = function_exists('firebird_charset_to_php_encoding')
            ? firebird_charset_to_php_encoding((string) $fbCharset)
            : null;

        if ($targetEncoding === null || strcasecmp($targetEncoding, $source) === 0 || strcasecmp($targetEncoding, 'ASCII') === 0) {
            return $str;
        }

        return self::convert($str, $source, $targetEncoding);
    }

    public static function convert(string $str, string $from, string $to): string
    {
        if (strcasecmp($from, $to) === 0) {
            return $str;
        }

        if (function_exists('mb_convert_encoding')) {
            $supported = array_map('strtoupper', mb_list_encodings());
            if (in_array(strtoupper($from), $supported, true) && in_array(strtoupper($to), $supported, true)) {
                $converted = @mb_convert_encoding($str, $to, $from);
                if ($converted !== false) {
                    return $converted;
                }
            }
        }

        if (function_exists('iconv')) {
            $converted = @iconv($from, $to . '//TRANSLIT//IGNORE', $str);
            if ($converted === false) {
                $converted = @iconv($from, $to . '//IGNORE', $str);
            }
            if ($converted !== false) {
                return $converted;
            }
        }

        return $str;
    }

    public static function escapeHtml(mixed $str, ?string $fbCharset = null, string $encoding = 'UTF-8'): string
    {
        $converted = (string) self::toHtml((string) $str, $fbCharset, $encoding);

        return htmlspecialchars($converted, ENT_QUOTES | ENT_SUBSTITUTE, $encoding);
    }

    public static function isTextBlob(mixed $content): bool
    {
        if (!is_string($content)) {
            return false;
        }
        if ($content === '') {
            return true;
        }
        if (str_contains($content, "\0")) {
            return false;
        }
        if (preg_match('/[\x01-\x08\x0B\x0C\x0E-\x1F]/', $content) === 1) {
            return false;
        }

        return true;
    }
}
