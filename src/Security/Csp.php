<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class Csp
{
    public static function nonce(): string
    {
        if (empty($GLOBALS['fbwa_csp_nonce']) || !is_string($GLOBALS['fbwa_csp_nonce'])) {
            $GLOBALS['fbwa_csp_nonce'] = base64_encode(random_bytes(16));
        }

        return $GLOBALS['fbwa_csp_nonce'];
    }

    public static function nonceAttr(): string
    {
        return ' nonce="' . htmlspecialchars(self::nonce(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    }

    public static function headerValue(): string
    {
        return "default-src 'self'; base-uri 'self'; form-action 'self'; object-src 'none'; "
            . "script-src 'self' 'nonce-" . self::nonce() . "'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "font-src 'self' data:; "
            . "img-src 'self' data:; "
            . "frame-ancestors 'self';";
    }

    public static function reset(): void
    {
        unset($GLOBALS['fbwa_csp_nonce']);
    }
}
