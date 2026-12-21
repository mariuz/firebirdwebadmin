<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Controller;

use FirebirdWebAdmin\Core\SessionManager;
use FirebirdWebAdmin\Database\FirebirdConnection;
use FirebirdWebAdmin\Security\Csrf;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if (strtoupper($request->getMethod()) === 'GET') {
            $query = $request->getQueryParams();
            $token = isset($query['csrf']) && is_string($query['csrf']) ? $query['csrf'] : '';
            if (!Csrf::verify($token)) {
                $response->getBody()->write('Invalid or missing CSRF token');
                return $response
                    ->withStatus(403)
                    ->withHeader('Content-Type', 'text/plain; charset=UTF-8');
            }
        }

        if (isset($GLOBALS['dbhandle'])) {
            FirebirdConnection::close($GLOBALS['dbhandle']);
        }

        $GLOBALS['s_connected'] = false;
        if (isset($GLOBALS['s_login']) && is_array($GLOBALS['s_login'])) {
            $GLOBALS['s_login']['password'] = '';
        }

        SessionManager::destroy();

        return $response
            ->withStatus(302)
            ->withHeader('Location', 'database.php');
    }
}
