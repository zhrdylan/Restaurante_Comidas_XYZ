<?php
declare(strict_types=1);

/**
 * Enrutador para el servidor embebido de PHP (php -S)
 * Comidas XYZ - Sistema Centralizado de Menús y Facturación
 *
 * Permite servir archivos estáticos directamente desde public/
 * y redirigir todas las demás peticiones al Front Controller (public/index.php).
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
$publicDir = is_dir(__DIR__ . '/public') ? __DIR__ . '/public' : __DIR__;

// Si el archivo estático existe dentro de public/, delegar al servidor nativo
if ($uri !== '/' && file_exists($publicDir . $uri) && !is_dir($publicDir . $uri)) {
    return false;
}

// Para cualquier otra ruta, despachar a través de public/index.php
require_once $publicDir . '/index.php';
