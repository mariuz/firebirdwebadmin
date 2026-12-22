<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Typed configuration, validation, filename templating, and MIME mapping
 * for FirebirdWebAdmin's CSV / SQL / External Table data exporter.
 */
final class ExportConfig
{
    /**
     * Build the default export configuration structure.
     *
     * @param list<string> $dbTables
     * @return array<string, mixed>
     */
    public static function defaults(array $dbTables = [], ?string $dateFormat = null, ?string $timeFormat = null): array
    {
        $dateDefault = ($dateFormat !== null && $dateFormat !== '') ? $dateFormat : 'Y-m-d';
        $timeDefault = ($timeFormat !== null && $timeFormat !== '') ? $timeFormat : 'H:i:s';

        return [
            'format' => 'csv',
            'source' => [
                'option' => 'table',
                'table' => '',
                'dbtables' => $dbTables,
                'query' => '',
            ],
            'target' => [
                'option' => 'screen',
                'filename' => '__TABLE__-%Y%m%d.csv',
            ],
            'general' => [
                'replnull' => 'NULL',
                'date' => $dateDefault,
                'time' => $timeDefault,
                'ignore_blobs' => false,
            ],
            'csv' => [
                'fterm' => ';',
                'fencl' => '"',
                'ftencl' => 'nonnum',
                'fesc' => '"',
                'lterm' => '\n',
                'fnamesf' => true,
            ],
            'sql' => [
                'cnames' => true,
                'qnames' => false,
                'cfields' => false,
                'info' => true,
                'lineend' => '\n',
                'ttable' => '__TABLE__',
            ],
        ];
    }

    /**
     * Reset general and format-specific options back to defaults.
     *
     * @param array<string, mixed> $export
     * @param list<string> $dbTables
     * @return array<string, mixed>
     */
    public static function applyDefaults(
        string $format,
        array $export,
        array $dbTables = [],
        ?string $dateFormat = null,
        ?string $timeFormat = null,
    ): array {
        $defaults = self::defaults($dbTables, $dateFormat, $timeFormat);
        $export['general'] = $defaults['general'];
        if (array_key_exists($format, $defaults)) {
            $export[$format] = $defaults[$format];
        }

        if (is_array($export['target'] ?? null) && ($export['target']['option'] ?? '') === 'file') {
            $defaultTarget = $defaults['target'];
            $defaultFilename = is_array($defaultTarget) ? (string) ($defaultTarget['filename'] ?? '') : '';
            $export['target']['filename'] = self::fixFilenameSuffix($defaultFilename, $format);
        }

        return $export;
    }

    /**
     * Validate export configuration before running export queries.
     *
     * @param array<string, mixed> $export
     * @return array{0: string, 1: string}
     */
    public static function validate(array $export, string $selectTableWarning): array
    {
        $error = '';
        $warning = '';

        $source = is_array($export['source'] ?? null) ? $export['source'] : [];
        if (($source['option'] ?? '') === 'table' && empty($source['table'])) {
            $warning .= $selectTableWarning;
        }

        return [$error, $warning];
    }

    public static function fixFilenameSuffix(string $filename, string $format): string
    {
        if (strlen($filename) >= 4 && substr($filename, strlen($filename) - 4, 1) === '.') {
            return substr($filename, 0, -3) . $format;
        }

        return $filename;
    }

    public static function mimetype(string $format): string
    {
        return match ($format) {
            'csv' => 'text/csv',
            'sql' => 'text/sql',
            default => 'application/octet-stream',
        };
    }

    public static function replaceEscapeSequences(string $input): string
    {
        return str_replace(['\n', '\r', '\t', '\s', '\\\\'], ["\n", "\r", "\t", ' ', '\\'], $input);
    }

    public static function replacePlaceholders(string $value, string $db, string $table, ?int $timestamp = null): string
    {
        $value = str_replace(['__DB__', '__TABLE__'], [$db, $table], $value);
        $ts = $timestamp ?? time();

        $replacements = [
            '%%' => '%',
            '%Y' => date('Y', $ts),
            '%y' => date('y', $ts),
            '%m' => date('m', $ts),
            '%d' => date('d', $ts),
            '%H' => date('H', $ts),
            '%M' => date('i', $ts),
            '%S' => date('s', $ts),
            '%j' => sprintf('%03d', (int) date('z', $ts) + 1),
            '%w' => date('w', $ts),
            '%W' => date('W', $ts),
        ];

        return strtr($value, $replacements);
    }

    public static function prepareValue(mixed $value, string $colType): mixed
    {
        if ($value === null) {
            return null;
        }
        if ($colType === 'CHAR' && is_string($value)) {
            return rtrim($value);
        }

        return $value;
    }
}
