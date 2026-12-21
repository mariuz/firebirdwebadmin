<?php
declare(strict_types=1);

namespace FirebirdWebAdmin;

use FirebirdWebAdmin\Controller\AuthController;
use FirebirdWebAdmin\Controller\HealthController;
use FirebirdWebAdmin\Controller\PageController;
use FirebirdWebAdmin\Controller\PanelController;
use FirebirdWebAdmin\Controller\RpcController;
use FirebirdWebAdmin\Controller\SettingsController;
use FirebirdWebAdmin\Middleware\CsrfMiddleware;
use FirebirdWebAdmin\Middleware\SecurityHeadersMiddleware;
use FirebirdWebAdmin\Middleware\SessionMiddleware;
use FirebirdWebAdmin\View\TwigFactory;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;
use Twig\Environment;

final class AppFactory
{
    /**
     * @return App<\Psr\Container\ContainerInterface|null>
     */
    public static function create(?Environment $twig = null): App
    {
        $app = SlimAppFactory::create();
        // Slim 4 executes middleware LIFO (last added = outermost):
        // SecurityHeaders -> Error -> Session -> BodyParsing -> Csrf -> Routing -> Handler
        $app->addRoutingMiddleware();
        $app->add(new CsrfMiddleware());
        $app->addBodyParsingMiddleware();
        $app->add(new SessionMiddleware());
        $app->addErrorMiddleware(false, false, false);
        $app->add(new SecurityHeadersMiddleware());

        // Ensure Twig environment can be initialized cleanly if passed in
        if ($twig === null) {
            TwigFactory::create();
        }

        // Core health, auth, settings, and panel action routes
        $app->get('/', [HealthController::class, 'home']);
        $app->get('/index.php', [HealthController::class, 'home']);
        $app->get('/health', [HealthController::class, 'status']);

        $app->map(['GET', 'POST'], '/logout', [AuthController::class, 'logout']);
        $app->map(['GET', 'POST'], '/logout.php', [AuthController::class, 'logout']);

        $app->post('/settings', [SettingsController::class, 'update']);
        $app->post('/settings.php', [SettingsController::class, 'update']);

        $app->get('/panel/toggle', [PanelController::class, 'toggle']);
        $app->get('/toggle_fold_panel.php', [PanelController::class, 'toggle']);

        // Main application pages (both clean extensionless routes and legacy .php URLs)
        $app->map(['GET', 'POST'], '/database', [PageController::class, 'database']);
        $app->map(['GET', 'POST'], '/database.php', [PageController::class, 'database']);

        $app->map(['GET', 'POST'], '/sql', [PageController::class, 'sql']);
        $app->map(['GET', 'POST'], '/sql.php', [PageController::class, 'sql']);

        $app->map(['GET', 'POST'], '/tables', [PageController::class, 'tables']);
        $app->map(['GET', 'POST'], '/tables.php', [PageController::class, 'tables']);

        $app->map(['GET', 'POST'], '/data', [PageController::class, 'data']);
        $app->map(['GET', 'POST'], '/data.php', [PageController::class, 'data']);

        $app->map(['GET', 'POST'], '/accessories', [PageController::class, 'accessories']);
        $app->map(['GET', 'POST'], '/accessories.php', [PageController::class, 'accessories']);

        $app->map(['GET', 'POST'], '/users', [PageController::class, 'user']);
        $app->map(['GET', 'POST'], '/user.php', [PageController::class, 'user']);

        $app->map(['GET', 'POST'], '/admin', [PageController::class, 'admin']);
        $app->map(['GET', 'POST'], '/admin.php', [PageController::class, 'admin']);

        // Auxiliary page & binary endpoints
        $app->map(['GET', 'POST'], '/watchtable', [PageController::class, 'watchtable']);
        $app->map(['GET', 'POST'], '/watchtable.php', [PageController::class, 'watchtable']);

        $app->map(['GET', 'POST'], '/showblob', [PageController::class, 'showblob']);
        $app->map(['GET', 'POST'], '/showblob.php', [PageController::class, 'showblob']);

        $app->get('/showimage', [PageController::class, 'showimage']);
        $app->get('/showimage.php', [PageController::class, 'showimage']);

        $app->get('/iframe_content', [PageController::class, 'iframeContent']);
        $app->get('/iframe_content.php', [PageController::class, 'iframeContent']);

        // CSRF-protected POST XHR RPC endpoints
        $app->post('/rpc', [RpcController::class, 'handle']);
        $app->post('/inc/xml_http_request_server.php', [RpcController::class, 'handle']);

        return $app;
    }
}
