<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Router\Request;
use App\Router\Response;
use App\Utils\Csrf;
use Closure;

/**
 * Middleware para validación de tokens anti-CSRF en peticiones HTTP mutables (POST, PUT, DELETE)
 */
class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        $method = $request->getMethod();

        if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            // Extraer token de campo POST o cabecera X-CSRF-TOKEN / X-XSRF-TOKEN
            $token = $request->post('csrf_token')
                ?? $request->getHeader('X-CSRF-TOKEN')
                ?? $request->getHeader('X-XSRF-TOKEN');

            if (!is_string($token) || !Csrf::validateToken($token)) {
                if ($request->isJson()) {
                    return Response::json([
                        'error'  => 'Token de seguridad CSRF inválido o expirado.',
                        'status' => 419
                    ], 419);
                }

                return Response::html(
                    '<!DOCTYPE html><html><head><title>419 Sesión Expirada</title></head><body><h1>419 Página Expirada</h1><p>El token de seguridad ha caducado. Regrese e intente de nuevo.</p></body></html>',
                    419
                );
            }
        }

        return $next($request);
    }
}
