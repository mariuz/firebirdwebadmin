<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use FirebirdWebAdmin\Database\Charset;

/**
 * Pure SQL result-table HTML renderer and SQL history buffer pointer helpers.
 */
final class SqlResultFormatter
{
    /**
     * Render a SQL SELECT result set as a Bootstrap 5 HTML table.
     *
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $fieldInfo
     */
    public static function renderTable(array $rows, array $fieldInfo, int $index, ?string $fbCharset = null): string
    {
        if ($rows === []) {
            return '';
        }

        $headers = [];
        foreach (array_keys($rows[0]) as $colName) {
            $headers[] = Charset::escapeHtml((string) $colName, $fbCharset);
        }

        $table = '<table class="table table-bordered table-hover" id="resulttable_' . $index . "\">\n"
            . "   <thead><tr align=\"left\">\n"
            . '      <th>' . implode('</th><th>', $headers) . "</th>\n"
            . "   </tr></thead>\n";

        foreach ($rows as $row) {
            $table .= "   <tr>\n";
            $nr = 0;
            foreach ($row as $val) {
                if ($val === null) {
                    $cell = '<i>NULL</i>';
                } elseif (is_array($val) && !empty($val['__is_binary_blob'])) {
                    $cell = '<i>BLOB</i>';
                } elseif (is_array($val) && array_key_exists('__blob_text', $val)) {
                    $rawText = is_scalar($val['__blob_text']) ? (string) $val['__blob_text'] : '';
                    $cell = Charset::escapeHtml(trim($rawText), $fbCharset);
                } elseif (($fieldInfo[$nr]['type'] ?? '') === 'BLOB' && !empty($val)) {
                    $cell = '<i>BLOB</i>';
                } else {
                    $rawStr = is_scalar($val) ? (string) $val : '';
                    $cell = Charset::escapeHtml(trim($rawStr), $fbCharset);
                }
                $table .= '      <td>&nbsp;' . $cell . "</td>\n";
                ++$nr;
            }
            $table .= "   </tr>\n";
        }

        return $table . "</table>\n";
    }

    /**
     * Advance or rewind the circular SQL history buffer pointer.
     */
    public static function advancePointer(int $current, string $direction, int $historySize): int
    {
        if ($historySize <= 1) {
            return 0;
        }

        if ($direction === 'next') {
            return ($current < $historySize - 1) ? $current + 1 : 0;
        }
        if ($direction === 'prev') {
            return ($current <= 0) ? $historySize - 1 : $current - 1;
        }

        return max(0, min($current, $historySize - 1));
    }

    /**
     * Determine whether a SQL script should be stored in the session history buffer.
     */
    public static function shouldPersistScript(string $script, int $maxLines): bool
    {
        return $maxLines === 0 || substr_count($script, "\n") <= $maxLines;
    }
}
