<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

/**
 * Safe request parameter extractor with explicit superglobal allowlisting.
 */
final class RequestInput
{
    /**
     * Read and normalize a value from POST, GET, or an explicit source array.
     *
     * @param array<string, mixed>|null $sourceArray
     * @return string|array<int|string, mixed>|null
     */
    public static function get(string $name, string $source = 'POST', ?array $sourceArray = null): string|array|null
    {
        $upper = strtoupper($source);
        if ($sourceArray === null) {
            $sourceArray = match ($upper) {
                'POST' => $_POST,
                'GET' => $_GET,
                'COOKIE' => $_COOKIE,
                default => [],
            };
        }

        if (!array_key_exists($name, $sourceArray)) {
            return null;
        }

        $value = $sourceArray[$name];
        if (is_array($value)) {
            return $value;
        }

        $trimmed = trim(is_scalar($value) ? (string) $value : '');
        if ($upper === 'GET') {
            return urldecode($trimmed);
        }

        return $trimmed;
    }

    /**
     * Read a scalar string parameter, returning $default when absent or non-scalar.
     *
     * @param array<string, mixed>|null $sourceArray
     */
    public static function getString(string $name, string $source = 'POST', string $default = '', ?array $sourceArray = null): string
    {
        $val = self::get($name, $source, $sourceArray);

        return is_string($val) ? $val : $default;
    }
}
