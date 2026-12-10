<?php
declare(strict_types=1);

namespace App\Config;

/**
 * Gestor centralizado de configuración de la aplicación
 */
class Config
{
    /**
     * @var array<string, mixed>|null Caché en memoria de configuraciones
     */
    private static ?array $settings = null;

    /**
     * Inicializa o retorna el arreglo completo de configuraciones.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$settings === null) {
            self::$settings = [
                'app' => [
                    'name'     => Env::get('APP_NAME', 'Comidas XYZ'),
                    'env'      => Env::get('APP_ENV', 'local'),
                    'debug'    => Env::getBool('APP_DEBUG', true),
                    'url'      => Env::get('APP_URL', 'http://localhost'),
                    'timezone' => Env::get('APP_TIMEZONE', 'America/Bogota'),
                ],
                'db' => [
                    'connection' => Env::get('DB_CONNECTION', 'mysql'),
                    'host'       => Env::get('DB_HOST', '127.0.0.1'),
                    'port'       => Env::getInt('DB_PORT', 3306),
                    'database'   => Env::get('DB_DATABASE', 'comidas_xyz'),
                    'username'   => Env::get('DB_USERNAME', 'root'),
                    'password'   => Env::get('DB_PASSWORD', ''),
                    'charset'    => Env::get('DB_CHARSET', 'utf8mb4'),
                    'collation'  => Env::get('DB_COLLATION', 'utf8mb4_0900_ai_ci'),
                ],
                'session' => [
                    'lifetime' => Env::getInt('SESSION_LIFETIME', 7200),
                ],
                'csrf' => [
                    'secret' => Env::get('CSRF_SECRET', 'secret_key_comidas_xyz_default_fallback_2026'),
                ],
                'tax' => [
                    'impoconsumo_porcentaje' => 8.00,
                ],
                'roles' => [
                    'admin'    => 1,
                    'operario' => 2,
                ],
                'paths' => [
                    'root'   => dirname(__DIR__, 2),
                    'src'    => dirname(__DIR__),
                    'views'  => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views',
                    'public' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public',
                ],
            ];
        }

        return self::$settings;
    }

    /**
     * Obtiene una configuración mediante notación de puntos (ej: 'app.name', 'db.host').
     *
     * @param string $key Clave en notación punto o simple
     * @param mixed $default Valor por defecto si no existe
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = self::all();

        if (array_key_exists($key, $settings)) {
            return $settings[$key];
        }

        $segments = explode('.', $key);
        $current = $settings;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * Reinicia la configuración en memoria (útil para pruebas).
     */
    public static function reset(): void
    {
        self::$settings = null;
    }
}
