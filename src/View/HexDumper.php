<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

/**
 * Formats binary BLOB bytes into structured 16-byte offset / hex / ASCII rows
 * for rendering in templates/showblob.html.twig.
 */
final class HexDumper
{
    /**
     * @return list<array{offset: string, hex: string, ascii: string}>
     */
    public static function formatRows(string $data): array
    {
        $len = strlen($data);
        if ($len === 0) {
            return [];
        }

        $rows = [];
        for ($offset = 0; $offset < $len; $offset += 16) {
            $hexParts = [];
            $ascii = '';
            $end = min($offset + 16, $len);
            for ($p = $offset; $p < $end; ++$p) {
                $byte = ord($data[$p]);
                $hexParts[] = sprintf('%02x', $byte);
                $ascii .= ($byte > 31 && $byte < 128) ? $data[$p] : '.';
            }

            $rows[] = [
                'offset' => sprintf('%08x', $offset),
                'hex' => implode(' ', $hexParts),
                'ascii' => $ascii,
            ];
        }

        return $rows;
    }
}
