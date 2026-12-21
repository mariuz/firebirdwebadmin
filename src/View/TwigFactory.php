<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use FirebirdWebAdmin\Security\Csp;
use FirebirdWebAdmin\Security\Csrf;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class TwigFactory
{
    public static function create(?string $templatesDir = null, ?string $cacheDir = null): Environment
    {
        $dir = $templatesDir ?? dirname(__DIR__, 2) . '/templates';
        $loader = new FilesystemLoader($dir);

        $twig = new Environment($loader, [
            'autoescape' => 'html',
            'cache' => $cacheDir ?? false,
            'auto_reload' => true,
        ]);

        $twig->addFunction(new TwigFunction('csrf_token', [Csrf::class, 'token']));
        $twig->addFunction(new TwigFunction('csrf_field', [Csrf::class, 'field'], ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('csp_nonce', [Csp::class, 'nonce']));
        $twig->addFunction(new TwigFunction('csp_nonce_attr', [Csp::class, 'nonceAttr'], ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('fbwa_icon', [UiHelper::class, 'icon'], ['is_safe' => ['html']]));

        return $twig;
    }
}
