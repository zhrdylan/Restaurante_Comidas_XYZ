<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;
use Closure;

/**
 * Middleware para Control de Acceso Basado en Roles (RBAC)
 * Restringe el acceso entre Rol 1 (Administrador) y Rol 2 (Operario de Facturación)
 */
class RbacMiddleware implements MiddlewareInterface
{
    /** @var array<int, int> */
    private array $rolesPermitidos;

    /**
     * @param int|array<int, int> $rolesPermitidos Roles autorizados (1 = Admin, 2 = Operario)
     */
    public function __construct(int|array $rolesPermitidos)
    {
        $this->rolesPermitidos = is_array($rolesPermitidos) ? $rolesPermitidos : [$rolesPermitidos];
    }

    public function handle(Request $request, Closure $next): Response
    {
        Session::start();
        $usuario = Session::get('usuario');
        $idRol = isset($usuario['id_rol']) ? (int)$usuario['id_rol'] : null;

        if ($idRol === null || !in_array($idRol, $this->rolesPermitidos, true)) {
            if ($request->isJson()) {
                return Response::json([
                    'error'  => 'Acceso denegado. No cuenta con privilegios suficientes para esta operación.',
                    'status' => 403
                ], 403);
            }

            $errorView = dirname(__DIR__, 2) . '/views/errors/403.php';
            if (file_exists($errorView)) {
                ob_start();
                require $errorView;
                $content = (string)ob_get_clean();
                return Response::html($content, 403);
            }

            return Response::html(
                '<!DOCTYPE html><html><head><title>403 Prohibido</title></head><body><h1>403 Forbidden</h1><p>Acceso denegado según políticas RBAC.</p></body></html>',
                403
            );
        }

        return $next($request);
    }
}
