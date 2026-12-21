<?php
declare(strict_types=1);

namespace FirebirdWebAdmin;

use FirebirdWebAdmin\Middleware\CsrfMiddleware;
use FirebirdWebAdmin\Middleware\SecurityHeadersMiddleware;
use FirebirdWebAdmin\View\TwigFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;
use Twig\Environment;

final class AppFactory
{
    public static function create(?Environment $twig = null): App
    {
        $app = SlimAppFactory::create();
        // Slim 4 executes middleware LIFO (last added = outermost):
        // SecurityHeaders -> Error -> BodyParsing -> Csrf -> Routing -> Handler
        $app->addRoutingMiddleware();
        $app->add(new CsrfMiddleware());
        $app->addBodyParsingMiddleware();
        $app->addErrorMiddleware(false, false, false);
        $app->add(new SecurityHeadersMiddleware());

        $twigEnv = $twig ?? TwigFactory::create();

        $app->get('/health', static function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
            $payload = json_encode([
                'status' => 'ok',
                'version' => defined('VERSION') ? VERSION : 'dev',
            ]);
            $response->getBody()->write($payload !== false ? $payload : '{"status":"ok"}');
            return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
        });

        $app->get('/v4/preview', static function (ServerRequestInterface $request, ResponseInterface $response) use ($twigEnv): ResponseInterface {
            $html = $twigEnv->render('layout.html.twig', [
                'title' => 'FirebirdWebAdmin',
                'charset' => 'UTF-8',
                'version' => defined('VERSION') ? VERSION : 'dev',
                'year' => (int) date('Y'),
                'connected' => false,
                'active_page' => 'Database',
                'nav_items' => [
                    ['key' => 'Database', 'label' => 'Database', 'href' => 'database.php'],
                    ['key' => 'Tables', 'label' => 'Tables', 'href' => 'tables.php'],
                    ['key' => 'Accessories', 'label' => 'Accessories', 'href' => 'accessories.php'],
                    ['key' => 'SQL', 'label' => 'SQL', 'href' => 'sql.php'],
                    ['key' => 'Data', 'label' => 'Data', 'href' => 'data.php'],
                    ['key' => 'Users', 'label' => 'Users', 'href' => 'user.php'],
                    ['key' => 'Admin', 'label' => 'Admin', 'href' => 'admin.php'],
                ],
                'alerts' => [],
            ]);
            $response->getBody()->write($html);
            return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
        });

        return $app;
    }
}
