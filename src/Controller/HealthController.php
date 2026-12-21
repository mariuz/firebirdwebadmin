<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HealthController
{
    public function status(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $payload = json_encode([
            'status' => 'ok',
            'version' => defined('VERSION') ? VERSION : 'dev',
        ]);
        $response->getBody()->write($payload !== false ? $payload : '{"status":"ok"}');

        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    public function home(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withStatus(302)
            ->withHeader('Location', 'database.php');
    }
}
