<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Router\Response;
use App\Utils\Csrf;
use App\Utils\Session;
use RuntimeException;

/**
 * Controlador Base con utilidades de renderizado SSR, inyección de variables globales y respuestas HTTP
 */
abstract class BaseController
{
    /**
     * Renderiza una vista PHP inyectando datos y envolviéndola en su layout correspondiente.
     *
     * @param string $view Ruta relativa de la vista (ej: 'auth/login')
     * @param array<string, mixed> $data Variables a exponer en la plantilla
     * @param string $layout Nombre del layout (ej: 'auth', 'main', o 'none')
     * @return Response
     */
    protected function render(string $view, array $data = [], string $layout = 'main'): Response
    {
        $viewsPath = dirname(__DIR__, 2) . '/views/';
        $viewFile = $viewsPath . ltrim($view, '/') . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException("La vista [{$view}] no existe en [{$viewFile}].");
        }

        // Datos globales inyectados en toda plantilla
        $globalData = [
            'usuario'   => Session::get('usuario'),
            'csrfToken' => Csrf::getToken(),
            'flash'     => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
                'info'    => Session::flash('info'),
            ]
        ];

        $mergedData = array_merge($globalData, $data);

        // Extraer variables en el ámbito local de la vista
        extract($mergedData, EXTR_SKIP);

        // Renderizar vista interna en buffer
        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        // Si no requiere layout envolvente, retornar contenido directo
        if ($layout === 'none' || empty($layout)) {
            return Response::html($content);
        }

        $layoutFile = $viewsPath . 'layouts/' . $layout . '.php';
        if (!file_exists($layoutFile)) {
            throw new RuntimeException("El layout maestro [{$layout}] no existe en [{$layoutFile}].");
        }

        // Renderizar layout con el $content inyectado
        ob_start();
        require $layoutFile;
        $layoutOutput = (string)ob_get_clean();

        return Response::html($layoutOutput);
    }

    /**
     * Emite una respuesta en formato JSON.
     */
    protected function json(mixed $data, int $statusCode = 200): Response
    {
        return Response::json($data, $statusCode);
    }

    /**
     * Redirige al cliente a una URL específica.
     */
    protected function redirect(string $url, int $statusCode = 302): Response
    {
        return Response::redirect($url, $statusCode);
    }
}
