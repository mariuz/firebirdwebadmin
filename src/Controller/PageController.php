<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use FirebirdWebAdmin\Core\SessionStore;
use FirebirdWebAdmin\Security\RedirectValidator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Slim 4 front-controller dispatcher for all application pages and auxiliary
 * endpoints under src/Pages/.
 */
final class PageController
{
    /**
     * Allowed page module map (route name => script filename under src/Pages/).
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'database' => 'database.php',
        'sql' => 'sql.php',
        'tables' => 'tables.php',
        'data' => 'data.php',
        'accessories' => 'accessories.php',
        'user' => 'user.php',
        'admin' => 'admin.php',
        'watchtable' => 'watchtable.php',
        'showblob' => 'showblob.php',
        'showimage' => 'showimage.php',
        'iframe_content' => 'iframe_content.php',
    ];

    public function database(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('database', $request, $response);
    }

    public function sql(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('sql', $request, $response);
    }

    public function tables(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('tables', $request, $response);
    }

    public function data(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('data', $request, $response);
    }

    public function accessories(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('accessories', $request, $response);
    }

    public function user(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('user', $request, $response);
    }

    public function admin(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('admin', $request, $response);
    }

    public function watchtable(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('watchtable', $request, $response);
    }

    public function showblob(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('showblob', $request, $response);
    }

    public function showimage(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('showimage', $request, $response);
    }

    public function iframeContent(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->dispatch('iframe_content', $request, $response);
    }

    public function dispatch(string $page, ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if (!isset(self::PAGES[$page])) {
            $response->getBody()->write('Not Found');
            return $response
                ->withStatus(404)
                ->withHeader('Content-Type', 'text/plain; charset=UTF-8');
        }

        $root = dirname(__DIR__, 2);
        $scriptPath = $root . '/src/Pages/' . self::PAGES[$page];

        $prevCwd = getcwd();
        $prevScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $prevMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $prevGet = $_GET;
        $prevPost = $_POST;

        $uriPath = $request->getUri()->getPath();
        $_SERVER['SCRIPT_NAME'] = ($uriPath !== '' && $uriPath !== '/') ? $uriPath : '/' . self::PAGES[$page];
        $_SERVER['REQUEST_METHOD'] = strtoupper($request->getMethod());

        if (PHP_SAPI === 'cli') {
            $_GET = $request->getQueryParams();
            $parsedBody = $request->getParsedBody();
            $_POST = is_array($parsedBody) ? $parsedBody : [];
        }

        $GLOBALS['fbwa_slim_request'] = true;
        $GLOBALS['fbwa_redirect_target'] = null;
        $GLOBALS['fbwa_status_code'] = null;
        $GLOBALS['fbwa_content_type'] = null;

        if ($prevCwd !== $root) {
            chdir($root);
        }

        $obLevel = ob_get_level();
        ob_start();
        try {
            self::runBridgedScript($scriptPath);
            $output = '';
            while (ob_get_level() > $obLevel) {
                $output = (string) ob_get_clean() . $output;
            }
        } catch (\Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }
            throw $e;
        } finally {
            if (is_string($prevCwd) && $prevCwd !== '' && getcwd() !== $prevCwd) {
                chdir($prevCwd);
            }
            if ($prevScriptName !== null) {
                $_SERVER['SCRIPT_NAME'] = $prevScriptName;
            }
            if ($prevMethod !== null) {
                $_SERVER['REQUEST_METHOD'] = $prevMethod;
            }
            if (PHP_SAPI === 'cli') {
                $_GET = $prevGet;
                $_POST = $prevPost;
            }
            $redirectTarget = $GLOBALS['fbwa_redirect_target'] ?? null;
            $statusCode = $GLOBALS['fbwa_status_code'] ?? null;
            $contentType = $GLOBALS['fbwa_content_type'] ?? null;
            unset(
                $GLOBALS['fbwa_slim_request'],
                $GLOBALS['fbwa_redirect_target'],
                $GLOBALS['fbwa_status_code'],
                $GLOBALS['fbwa_content_type']
            );
        }

        if (is_string($redirectTarget) && $redirectTarget !== '') {
            $hostHeader = $request->getHeaderLine('Host');
            $safeLocation = RedirectValidator::safeTarget(
                $redirectTarget,
                $hostHeader !== '' ? $hostHeader : null,
                'database.php'
            );

            return $response
                ->withStatus(302)
                ->withHeader('Location', $safeLocation);
        }

        $finalStatus = is_int($statusCode) ? $statusCode : 200;
        $finalContentType = is_string($contentType) && $contentType !== ''
            ? $contentType
            : 'text/html; charset=' . (is_string($GLOBALS['charset'] ?? null) ? $GLOBALS['charset'] : 'UTF-8');

        $response->getBody()->write($output);

        return $response
            ->withStatus($finalStatus)
            ->withHeader('Content-Type', $finalContentType);
    }

    /**
     * Execute a page script with all session and shared request globals bound
     * by reference so legacy inc/*.inc.php functions stay completely in sync.
     */
    private static function runBridgedScript(string $__fbwaScriptPath): void
    {
        foreach (SessionStore::bridgeKeys() as $__fbwaKey) {
            if (!array_key_exists($__fbwaKey, $GLOBALS)) {
                $GLOBALS[$__fbwaKey] = null;
            }
            $$__fbwaKey = &$GLOBALS[$__fbwaKey];
        }
        unset($__fbwaKey);

        require $__fbwaScriptPath;
    }
}
