<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

use FirebirdWebAdmin\Security\PathPolicy;

/**
 * Typed HTTP download header, standalone HTML head, and error block builders.
 */
final class HttpHelper
{
    /**
     * Build sanitized HTTP download headers for exported files.
     *
     * @return array<string, string>
     */
    public static function exportDownloadHeaders(string $mimetype, string $filename): array
    {
        $safeMime = str_replace(["\r", "\n"], '', $mimetype);
        $safeName = PathPolicy::sanitizeExportFilename($filename);

        return [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $safeMime,
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];
    }

    /**
     * Build a standalone Bootstrap 5 HTML <head> block with strictly self-hosted assets.
     */
    public static function htmlHead(string $title, string $charset = 'UTF-8'): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeCharset = htmlspecialchars($charset, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "\t<!DOCTYPE html>\n"
            . "        <html>\n"
            . "        <head>\n"
            . "          <title>{$safeTitle}</title>\n"
            . "\t  <meta http-equiv=\"Content-type\" content=\"text/html;charset={$safeCharset}\">\n"
            . "\t  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n"
            . "\t  <link href=\"./assets/lib/bootstrap/css/bootstrap.min.css\" rel=\"stylesheet\">\n"
            . "\t  <script src=\"./assets/lib/bootstrap/js/bootstrap.bundle.min.js\"></script>\n"
            . "          <script src=\"./js/miscellaneous.js\" type=\"text/javascript\"></script>\n"
            . "\t</head>";
    }

    /**
     * Format an escaped Firebird fatal error HTML block.
     */
    public static function formatFirebirdError(string $file, int|string $line, string $sql, string $message): string
    {
        $safeFile = htmlspecialchars($file, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLine = htmlspecialchars((string) $line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeSql = htmlspecialchars($sql, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<pre><b>Firebird Error</b><br>'
            . 'file: ' . $safeFile . ', line: ' . $safeLine . '<br>'
            . 'statement: ' . $safeSql . '<br>'
            . 'fbird_errmsg: ' . $safeMsg . '</pre>';
    }
}
