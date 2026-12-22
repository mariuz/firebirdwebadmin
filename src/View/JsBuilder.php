<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use FirebirdWebAdmin\Security\Csp;
use FirebirdWebAdmin\Security\Csrf;

/**
 * Generates CSP-nonce-protected inline JavaScript snippets with safe JSON encoding.
 */
final class JsBuilder
{
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

    public static function inlineScript(string $js): string
    {
        return '<script type="text/javascript"' . Csp::nonceAttr() . '>' . $js . "</script>\n";
    }

    public static function giveFocus(string $form, string $field): string
    {
        $jForm = json_encode($form, self::JSON_FLAGS);
        $jField = json_encode($field, self::JSON_FLAGS);

        return '<script type="text/javascript"' . Csp::nonceAttr() . ">\n"
            . "    if (document.forms[$jForm] && document.forms[$jForm].elements[$jField]) {\n"
            . "        document.forms[$jForm].elements[$jField].focus();\n"
            . "    }\n"
            . "</script>\n";
    }

    public static function windowResize(int $width, int $height): string
    {
        return '<script type="text/javascript"' . Csp::nonceAttr() . ">\n"
            . '   window.resizeTo(' . $width . ', ' . $height . ");\n"
            . "</script>\n";
    }

    public static function jsVariable(string $type, string $name, mixed $value): string
    {
        if (preg_match('/^[a-zA-Z_$][a-zA-Z0-9_$]*$/', $name) !== 1) {
            return '';
        }

        if ($type === 'string') {
            $strVal = is_scalar($value) ? (string) $value : '';
            $encoded = json_encode($strVal, self::JSON_FLAGS);
            $valStr = is_string($encoded) ? $encoded : "''";
        } else {
            $valStr = "''";
        }

        return 'var ' . $name . '=' . $valStr . ";\n";
    }

    public static function globalVariables(string $sessionName, string $rpcUrl, string $charset, ?string $csrfToken = null): string
    {
        $token = $csrfToken ?? Csrf::token();

        return '<script type="text/javascript"' . Csp::nonceAttr() . ">\n"
            . self::jsVariable('string', 'php_session_name', $sessionName)
            . self::jsVariable('string', 'php_xml_http_request_server_url', $rpcUrl)
            . self::jsVariable('string', 'php_charset', $charset)
            . self::jsVariable('string', 'php_csrf_token', $token)
            . "</script>\n";
    }
}
