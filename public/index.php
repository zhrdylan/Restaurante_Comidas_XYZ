<?php
declare(strict_types=1);

/**
 * FRONT CONTROLLER: Punto único de entrada a Comidas XYZ
 * Arquitectura: Front Controller + MVC Vanilla PHP 8.2+
 */

// 1. Cargar autoloader PSR-4 (Composer o fallback nativo)
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Config\Database;
use App\Config\Env;
use App\Controllers\AuthController;
use App\Controllers\ClienteController;
use App\Controllers\FacturaController;
use App\Controllers\MenuController;
use App\Controllers\ProductoController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RbacMiddleware;
use App\Router\Request;
use App\Router\Response;
use App\Router\Router;

// 2. Cargar variables de entorno locales
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    Env::load($envFile);
}

date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'America/Bogota'));

// 3. Configuración dinámica de errores según el entorno
$isLocal = Env::get('APP_ENV', 'local') === 'local';
$isDebug = Env::getBool('APP_DEBUG', true);

if ($isDebug || $isLocal) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// 4. Manejador global de excepciones no capturadas
set_exception_handler(function (Throwable $e) use ($isDebug): void {
    error_log("[ERROR 500]: " . $e->getMessage() . " en " . $e->getFile() . ":" . $e->getLine());

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    // Si la petición esperaba JSON, responder en JSON
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($accept, 'application/json') || str_contains($contentType, 'application/json')) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'error'   => 'Error interno del servidor',
            'mensaje' => $isDebug ? $e->getMessage() : 'Ocurrió un error inesperado',
            'status'  => 500
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $exception = $e;
    require __DIR__ . '/../views/errors/500.php';
    exit;
});

// 5. Inyección de encabezados de seguridad HTTP obligatorios
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// 6. Inicializar Enrutador
$router = new Router();

// Ruta raíz: redirige al módulo de autenticación /login
$router->get('/', function (Request $req): Response {
    return Response::redirect('/login');
});

// Endpoint de verificación de estado y salud del sistema
$router->get('/api/health', function (Request $req): Response {
    if (Env::get('SESSION_STORE') === 'database') {
        try {
            $connection = Database::getConnection();
            $tables = $connection->query(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
                AND table_name IN ('rol', 'usuario', 'cliente', 'producto', 'menu', 'menu_producto', 'factura', 'detalle_factura')"
            );
            if ((int) $tables->fetchColumn() !== 8) {
                return Response::json(['status' => 'degraded', 'database' => 'schema_incomplete'], 503);
            }
        } catch (Throwable $error) {
            error_log($error->getMessage());
            return Response::json(['status' => 'degraded', 'database' => 'unavailable'], 503);
        }
    }

    return Response::json([
        'status'    => 'ok',
        'sistema'   => 'Restaurante Comidas XYZ',
        'version'   => '1.0.0',
        'timestamp' => date('c'),
        'timezone'  => date_default_timezone_get()
    ]);
});

// Rutas de Autenticación y Control de Sesión
$router->get('/login', [AuthController::class, 'mostrarLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/logout', [AuthController::class, 'logout']);

// Middlewares de protección para Módulo 1 (Rol 1: Administrador de Menús y Productos)
$adminMiddleware = [AuthMiddleware::class, new RbacMiddleware(1)];
$adminPostMiddleware = [AuthMiddleware::class, new RbacMiddleware(1), CsrfMiddleware::class];

// Rutas del Módulo 1: Productos (RF-01)
$router->get('/productos', [ProductoController::class, 'index'], $adminMiddleware);
$router->get('/admin/productos', [ProductoController::class, 'index'], $adminMiddleware);
$router->get('/productos/crear', [ProductoController::class, 'crear'], $adminMiddleware);
$router->get('/admin/productos/crear', [ProductoController::class, 'crear'], $adminMiddleware);
$router->post('/productos/guardar', [ProductoController::class, 'guardar'], $adminPostMiddleware);
$router->post('/admin/productos/guardar', [ProductoController::class, 'guardar'], $adminPostMiddleware);
$router->get('/productos/editar/{id}', [ProductoController::class, 'editar'], $adminMiddleware);
$router->get('/admin/productos/editar/{id}', [ProductoController::class, 'editar'], $adminMiddleware);
$router->post('/productos/actualizar/{id}', [ProductoController::class, 'actualizar'], $adminPostMiddleware);
$router->post('/admin/productos/actualizar/{id}', [ProductoController::class, 'actualizar'], $adminPostMiddleware);
$router->post('/productos/inhabilitar/{id}', [ProductoController::class, 'inhabilitar'], $adminPostMiddleware);
$router->post('/admin/productos/estado/{id}', [ProductoController::class, 'inhabilitar'], $adminPostMiddleware);

// Rutas del Módulo 1: Menús Semanales (RF-02)
$router->get('/menus', [MenuController::class, 'index'], $adminMiddleware);
$router->get('/admin/menus', [MenuController::class, 'index'], $adminMiddleware);
$router->get('/menus/crear', [MenuController::class, 'crear'], $adminMiddleware);
$router->get('/admin/menus/crear', [MenuController::class, 'crear'], $adminMiddleware);
$router->post('/menus/guardar', [MenuController::class, 'guardar'], $adminPostMiddleware);
$router->post('/admin/menus/guardar', [MenuController::class, 'guardar'], $adminPostMiddleware);
$router->get('/menus/editar/{id}', [MenuController::class, 'editar'], $adminMiddleware);
$router->get('/admin/menus/editar/{id}', [MenuController::class, 'editar'], $adminMiddleware);
$router->post('/menus/actualizar/{id}', [MenuController::class, 'actualizar'], $adminPostMiddleware);
$router->post('/admin/menus/actualizar/{id}', [MenuController::class, 'actualizar'], $adminPostMiddleware);
$router->get('/menus/detalle/{id}', [MenuController::class, 'detalle'], $adminMiddleware);
$router->get('/admin/menus/detalle/{id}', [MenuController::class, 'detalle'], $adminMiddleware);

// API Endpoint de consulta de menú del día (accesible por POS y Admin)
$router->get('/api/menus/dia/{dia}', [MenuController::class, 'porDia'], [AuthMiddleware::class]);

// Middlewares de protección para Módulo 2 (Rol 2: Operario de Facturación exclusivamente - RNF-02)
$operarioMiddleware = [AuthMiddleware::class, new RbacMiddleware(2)];
$operarioPostMiddleware = [AuthMiddleware::class, new RbacMiddleware(2), CsrfMiddleware::class];

// Rutas del Módulo 2: Facturación POS y Liquidación con Impoconsumo 8% y UUID v4 (RF-04, RNF-03, RNF-05)
$router->get('/pos', [FacturaController::class, 'pos'], $operarioMiddleware);
$router->get('/facturacion', [FacturaController::class, 'pos'], $operarioMiddleware);
$router->post('/pos/liquidar', [FacturaController::class, 'emitir'], $operarioPostMiddleware);
$router->post('/api/facturas/emitir', [FacturaController::class, 'emitir'], $operarioPostMiddleware);
$router->get('/pos/factura/{uuid}', [FacturaController::class, 'detalle'], [AuthMiddleware::class]);
$router->get('/facturas/detalle/{uuid}', [FacturaController::class, 'detalle'], [AuthMiddleware::class]);

// Rutas del Módulo 2: Gestión y Búsqueda de Clientes en POS (RF-03)
$router->get('/pos/buscar-cliente', [ClienteController::class, 'buscarAjax'], $operarioMiddleware);
$router->get('/api/clientes/buscar', [ClienteController::class, 'buscarAjax'], $operarioMiddleware);
$router->post('/pos/crear-cliente', [ClienteController::class, 'guardarAjax'], $operarioPostMiddleware);
$router->post('/api/clientes/guardar', [ClienteController::class, 'guardarAjax'], $operarioPostMiddleware);

// 7. Capturar petición y despachar respuesta
$request = Request::fromGlobals();
$response = $router->dispatch($request);
$response->send();
