<?php
declare(strict_types=1);

namespace App\Router;

use App\Middleware\MiddlewareInterface;
use Closure;
use RuntimeException;
use Throwable;

/**
 * Enrutador orientado a objetos con soporte para parámetros dinámicos y pipeline de middlewares
 */
class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     path: string,
     *     pattern: string,
     *     paramNames: array<int, string>,
     *     action: callable|array,
     *     middlewares: array<int, MiddlewareInterface|string>
     * }>
     */
    private array $routes = [];

    /**
     * Registra una ruta HTTP GET.
     *
     * @param string $path Patrón de ruta (ej: '/productos' o '/productos/editar/{id}')
     * @param callable|array $action Controlador o función de callback
     * @param array<int, MiddlewareInterface|string> $middlewares Lista de middlewares a ejecutar
     */
    public function get(string $path, callable|array $action, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $action, $middlewares);
    }

    /**
     * Registra una ruta HTTP POST.
     *
     * @param string $path Patrón de ruta
     * @param callable|array $action Controlador o función de callback
     * @param array<int, MiddlewareInterface|string> $middlewares Lista de middlewares a ejecutar
     */
    public function post(string $path, callable|array $action, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $action, $middlewares);
    }

    /**
     * Registra una ruta HTTP PUT.
     */
    public function put(string $path, callable|array $action, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $action, $middlewares);
    }

    /**
     * Registra una ruta HTTP DELETE.
     */
    public function delete(string $path, callable|array $action, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $action, $middlewares);
    }

    /**
     * Registra una ruta en la tabla interna compilando los parámetros dinámicos a regex.
     */
    public function addRoute(string $method, string $path, callable|array $action, array $middlewares = []): void
    {
        $normalizedPath = '/' . trim($path, '/');
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        // Extraer nombres de parámetros dinámicos {param}
        $paramNames = [];
        $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function ($matches) use (&$paramNames) {
            $paramNames[] = $matches[1];
            return '([^/]+)';
        }, $normalizedPath);

        // Delimitar regex para coincidencia exacta
        $regexPattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method'      => strtoupper($method),
            'path'        => $normalizedPath,
            'pattern'     => $regexPattern,
            'paramNames'  => $paramNames,
            'action'      => $action,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * Despacha la petición HTTP buscando la ruta coincidente y ejecutando middlewares.
     */
    public function dispatch(Request $request): Response
    {
        $requestMethod = $request->getMethod();
        $requestPath = '/' . trim($request->getPath(), '/');
        if ($requestPath === '//') {
            $requestPath = '/';
        }

        foreach ($this->routes as $route) {
            // Permitir HEAD como equivalente a GET para verificación de encabezados
            $isHeadForGet = ($requestMethod === 'HEAD' && $route['method'] === 'GET');
            if ($route['method'] !== $requestMethod && !$isHeadForGet) {
                continue;
            }

            if (preg_match($route['pattern'], $requestPath, $matches)) {
                array_shift($matches); // Quitar coincidencia completa

                // Mapear parámetros posicionales o por nombre
                $params = $matches;

                return $this->runPipeline($request, $route['middlewares'], $route['action'], $params);
            }
        }

        return $this->handleNotFound($request);
    }

    /**
     * Ejecuta el pipeline de middlewares y finalmente la acción de la ruta.
     *
     * @param array<int, MiddlewareInterface|string> $middlewares
     * @param callable|array $action
     * @param array<int, string> $params
     */
    private function runPipeline(Request $request, array $middlewares, callable|array $action, array $params): Response
    {
        $coreAction = function (Request $req) use ($action, $params): Response {
            return $this->invokeAction($action, $req, $params);
        };

        // Enlazar los middlewares de derecha a izquierda
        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (Closure $next, MiddlewareInterface|string $middleware) {
                return function (Request $req) use ($middleware, $next): Response {
                    $instance = is_string($middleware) ? new $middleware() : $middleware;
                    if (!$instance instanceof MiddlewareInterface) {
                        throw new RuntimeException("La clase {$middleware} debe implementar MiddlewareInterface.");
                    }
                    return $instance->handle($req, $next);
                };
            },
            $coreAction
        );

        return $pipeline($request);
    }

    /**
     * Invoca la acción del controlador o callback.
     *
     * @param callable|array $action
     * @param array<int, string> $params
     */
    private function invokeAction(callable|array $action, Request $request, array $params): Response
    {
        if (is_array($action)) {
            [$class, $method] = $action;
            $controller = is_object($class) ? $class : new $class();

            if (!method_exists($controller, $method)) {
                throw new RuntimeException("El método [{$method}] no existe en el controlador [" . get_class($controller) . "].");
            }

            $result = $controller->$method($request, ...$params);
        } elseif (is_callable($action)) {
            $result = $action($request, ...$params);
        } else {
            throw new RuntimeException("Acción de ruta no válida.");
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        return Response::html((string)$result);
    }

    /**
     * Maneja rutas inexistentes (404).
     */
    private function handleNotFound(Request $request): Response
    {
        if ($request->isJson()) {
            return Response::json([
                'error'   => 'Ruta no encontrada',
                'path'    => $request->getPath(),
                'status'  => 404
            ], 404);
        }

        $errorView = dirname(__DIR__, 2) . '/views/errors/404.php';
        if (file_exists($errorView)) {
            ob_start();
            $path = $request->getPath();
            require $errorView;
            $content = (string)ob_get_clean();
            return Response::html($content, 404);
        }

        return Response::html(
            '<!DOCTYPE html><html><head><title>404 No Encontrado</title></head><body><h1>404 - Página no encontrada</h1><p>La ruta solicitada no existe en el sistema.</p></body></html>',
            404
        );
    }
}
