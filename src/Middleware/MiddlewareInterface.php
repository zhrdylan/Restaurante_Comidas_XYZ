<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Router\Request;
use App\Router\Response;
use Closure;

/**
 * Contrato obligatorio para todos los middlewares del pipeline HTTP
 */
interface MiddlewareInterface
{
    /**
     * Procesa una petición HTTP entrante o la delega al siguiente middleware.
     *
     * @param Request $request Petición HTTP encapsulada
     * @param Closure(Request): Response $next Siguiente eslabón de la cadena
     * @return Response Respuesta HTTP generada
     */
    public function handle(Request $request, Closure $next): Response;
}
