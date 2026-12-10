<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;
use Closure;

/**
 * Middleware para asegurar que la petición cuente con una sesión de usuario autenticada
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        Session::start();
        $usuario = Session::get('usuario');

        if (empty($usuario)) {
            if ($request->isJson()) {
                return Response::json(['error' => 'No autenticado. Inicie sesión para continuar.'], 401);
            }

            return Response::redirect('/login');
        }

        return $next($request);
    }
}
