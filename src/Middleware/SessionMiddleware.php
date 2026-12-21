<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Middleware;

use FirebirdWebAdmin\Core\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SessionMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (PHP_SAPI !== 'cli') {
            SessionManager::start();
        }

        return $handler->handle($request);
    }
}
