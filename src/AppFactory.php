<?php
declare(strict_types=1);

namespace FirebirdWebAdmin;

use FirebirdWebAdmin\Controller\AuthController;
use FirebirdWebAdmin\Controller\HealthController;
use FirebirdWebAdmin\Controller\PanelController;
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

        $app->get('/', [HealthController::class, 'home']);
        $app->get('/index.php', [HealthController::class, 'home']);
        $app->get('/health', [HealthController::class, 'status']);

        $app->map(['GET', 'POST'], '/logout', [AuthController::class, 'logout']);
        $app->map(['GET', 'POST'], '/logout.php', [AuthController::class, 'logout']);

        $app->post('/settings', [SettingsController::class, 'update']);
        $app->post('/settings.php', [SettingsController::class, 'update']);

        $app->get('/panel/toggle', [PanelController::class, 'toggle']);
        $app->get('/toggle_fold_panel.php', [PanelController::class, 'toggle']);

        return $app;
    }
}
