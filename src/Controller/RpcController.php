<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use FirebirdWebAdmin\Core\LanguageRegistry;
use FirebirdWebAdmin\Core\SessionStore;
use FirebirdWebAdmin\Database\FirebirdConnection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Slim 4 controller for CSRF-protected POST XHR RPC calls (/rpc and /inc/xml_http_request_server.php).
 */
final class RpcController
{
    /**
     * Strict allowlist of invocable RPC functions.
     *
     * @var list<string>
     */
    public const ALLOWED_FUNCTIONS = [
        'column_config_form',
        'closed_panel',
        'detail_view',
        'detail_close',
        'fk_values',
        'systable_filter_fields',
        'systable_filter_values',
        'table_columns_selectlist',
        'sql_buffer',
        'data_export_format_options',
        'set_export_target',
        'set_export_source',
        'comment_area',
    ];

    public function handle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $root = dirname(__DIR__, 2);
        require_once $root . '/inc/configuration.inc.php';
        require_once $root . '/inc/session.inc.php';
        require_once $root . '/inc/functions.inc.php';
        require_once $root . '/inc/firebird.inc.php';
        require_once $root . '/inc/panel_elements.inc.php';
        require_once $root . '/src/Pages/rpc_handlers.php';

        if (defined('DEBUG') && DEBUG === true) {
            require_once $root . '/inc/debug_funcs.inc.php';
        }

        SessionStore::hydrateGlobals();

        $defaultLang = defined('LANGUAGE') ? (string) LANGUAGE : 'english';
        $currentLang = isset($GLOBALS['s_cust']['language']) && is_string($GLOBALS['s_cust']['language'])
            ? $GLOBALS['s_cust']['language']
            : $defaultLang;
        self::loadLanguageIntoGlobals(LanguageRegistry::resolvePath($root . '/lang', $currentLang, $defaultLang));

        $GLOBALS['dbhandle'] = !empty($GLOBALS['s_connected']) ? db_connect() : false;

        $server = isset($GLOBALS['s_login']['server']) && is_string($GLOBALS['s_login']['server'])
            ? $GLOBALS['s_login']['server']
            : '';
        [$family, $version] = server_info($server);
        if (!defined('SERVER_FAMILY')) {
            define('SERVER_FAMILY', $family);
        }
        if (!defined('SERVER_VERSION')) {
            define('SERVER_VERSION', $version);
        }

        $parsedBody = $request->getParsedBody();
        $post = is_array($parsedBody) ? $parsedBody : $_POST;

        $func = isset($post['f']) && is_string($post['f']) ? trim($post['f']) : '';
        if (!in_array($func, self::ALLOWED_FUNCTIONS, true) || !function_exists($func)) {
            FirebirdConnection::close($GLOBALS['dbhandle'] ?? null);
            $response->getBody()->write('bad request!');

            return $response
                ->withStatus(400)
                ->withHeader('Content-Type', 'text/plain; charset=' . self::charset());
        }

        /** @var array<int, string> $indexedArgs */
        $indexedArgs = [];
        foreach ($post as $name => $value) {
            if (is_string($name) && preg_match('/^p([0-9]+)$/', $name, $m) === 1) {
                $indexedArgs[(int) $m[1]] = is_scalar($value) ? trim((string) $value) : '';
            }
        }
        ksort($indexedArgs, SORT_NUMERIC);
        $funcArgs = array_values($indexedArgs);

        $GLOBALS['fbwa_rpc_content_type'] = 'text/plain; charset=' . self::charset();
        http_response_code(200);
        $obLevel = ob_get_level();
        ob_start();
        try {
            call_user_func_array($func, $funcArgs);
            $output = '';
            while (ob_get_level() > $obLevel) {
                $output = (string) ob_get_clean() . $output;
            }
            $code = http_response_code();
            $finalStatus = is_int($code) && $code >= 100 ? $code : 200;
        } catch (\Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }
            throw $e;
        } finally {
            SessionStore::persistGlobals();
            FirebirdConnection::close($GLOBALS['dbhandle'] ?? null);
            $contentType = is_string($GLOBALS['fbwa_rpc_content_type'] ?? null)
                ? $GLOBALS['fbwa_rpc_content_type']
                : 'text/plain; charset=' . self::charset();
            unset($GLOBALS['fbwa_rpc_content_type']);
        }

        $response->getBody()->write($output);

        return $response
            ->withStatus($finalStatus)
            ->withHeader('Content-Type', $contentType);
    }

    private static function loadLanguageIntoGlobals(string $__fbwaLangPath): void
    {
        $langVars = [
            'ERRORS',
            'WARNINGS',
            'MESSAGES',
            'charset',
            'acc_strings',
            'adm_strings',
            'button_strings',
            'db_strings',
            'dt_strings',
            'info_strings',
            'menu_strings',
            'ptitle_strings',
            'sql_strings',
            'tb_strings',
            'usr_strings',
        ];
        foreach ($langVars as $__fbwaKey) {
            if (!array_key_exists($__fbwaKey, $GLOBALS)) {
                $GLOBALS[$__fbwaKey] = null;
            }
            $$__fbwaKey = &$GLOBALS[$__fbwaKey];
        }
        unset($__fbwaKey, $langVars);

        require $__fbwaLangPath;
    }

    private static function charset(): string
    {
        return is_string($GLOBALS['charset'] ?? null) && $GLOBALS['charset'] !== ''
            ? $GLOBALS['charset']
            : 'UTF-8';
    }
}
