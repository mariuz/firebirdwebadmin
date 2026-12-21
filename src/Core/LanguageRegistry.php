<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

final class LanguageRegistry
{
    public const ALLOWED_FILES = [
        'czech' => 'Czech.inc.php',
        'dutch' => 'dutch.inc.php',
        'english' => 'english.inc.php',
        'german' => 'german.inc.php',
        'hungarian' => 'hungarian.inc.php',
        'japanese' => 'japanese.inc.php',
        'polish' => 'polish.inc.php',
        'portuguese, brazilian' => 'Portuguese, Brazilian.inc.php',
        'romanian' => 'Romanian.inc.php',
        'russian' => 'Russian.inc.php',
        'spanish' => 'spanish.inc.php',
    ];

    public const LANGUAGES = [
        'Czech', 'Dutch', 'English', 'German', 'Hungarian', 'Japanese',
        'Polish', 'Portuguese, Brazilian', 'Romanian', 'Russian', 'Spanish',
    ];

    public static function sanitize(mixed $lang, string $defaultLang = 'english'): string
    {
        if (!is_string($lang) || $lang === '') {
            return $defaultLang;
        }

        $key = strtolower(trim($lang));
        if (isset(self::ALLOWED_FILES[$key])) {
            return substr(self::ALLOWED_FILES[$key], 0, -8);
        }

        return $defaultLang;
    }

    public static function resolvePath(?string $path = null, mixed $lang = null, string $defaultLang = 'english'): string
    {
        if ($path === null || $path === '') {
            $path = '.' . DIRECTORY_SEPARATOR . 'lang';
        }
        $path = rtrim($path, '/\\');

        if (is_string($lang) && $lang !== '' && $lang !== '1') {
            $requested = $lang;
        } elseif (isset($_SESSION['s_cust']['language']) && is_string($_SESSION['s_cust']['language']) && $_SESSION['s_cust']['language'] !== '' && $_SESSION['s_cust']['language'] !== '1') {
            $requested = $_SESSION['s_cust']['language'];
        } else {
            $requested = $defaultLang;
        }

        $key = strtolower(trim($requested));
        $defaultKey = strtolower($defaultLang);
        $filename = self::ALLOWED_FILES[$key] ?? (self::ALLOWED_FILES[$defaultKey] ?? 'english.inc.php');

        return $path . DIRECTORY_SEPARATOR . $filename;
    }
}
