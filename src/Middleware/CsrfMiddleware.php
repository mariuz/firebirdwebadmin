<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Middleware;

use FirebirdWebAdmin\Security\Csrf;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    private const UNSAFE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        Csrf::token();

        if (in_array(strtoupper($request->getMethod()), self::UNSAFE_METHODS, true)) {
            $token = $request->getHeaderLine('X-CSRF-Token');
            if ($token === '') {
                $parsed = $request->getParsedBody();
                if (is_array($parsed) && isset($parsed['csrf_token']) && is_string($parsed['csrf_token'])) {
                    $token = $parsed['csrf_token'];
                }
            }

            if (!Csrf::verify($token)) {
                $response = new Response(403);
                $response->getBody()->write('Invalid or missing CSRF token');
                return $response->withHeader('Content-Type', 'text/plain; charset=UTF-8');
            }
        }

        return $handler->handle($request);
    }
}
