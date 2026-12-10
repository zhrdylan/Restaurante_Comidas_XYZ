<?php
declare(strict_types=1);

namespace App\Utils;

use App\Config\Env;

/**
 * Gestor seguro de sesiones HTTP con protección contra fijación de sesión y cookies endurecidas
 */
class Session
{
    private static bool $started = false;

    /**
     * Inicializa la sesión de forma segura si no está activa.
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || Env::get('APP_ENV') === 'production';

        if (!headers_sent()) {
            // Configuración de endurecimiento de sesiones
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            if (session_status() === PHP_SESSION_NONE) {
                if (Env::get('SESSION_STORE') === 'database') {
                    $lifetime = Env::getInt('SESSION_LIFETIME', 7200);
                    ini_set('session.gc_maxlifetime', (string) $lifetime);
                    session_set_save_handler(new DatabaseSessionHandler($lifetime), true);
                }
                session_start();
            }
        } else {
            // Entornos CLI o donde las cabeceras ya fueron emitidas
            if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
                @session_start();
            }
        }

        if (!isset($_SESSION)) {
            $_SESSION = [];
        }

        self::$started = true;
    }

    /**
     * Obtiene un valor de la sesión.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Establece un valor en la sesión.
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Comprueba si una clave existe en la sesión.
     */
    public static function has(string $key): bool
    {
        self::start();
        return array_key_exists($key, $_SESSION);
    }

    /**
     * Elimina una clave de la sesión.
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Regenera el ID de sesión para prevenir Session Fixation.
     */
    public static function regenerate(bool $deleteOldSession = true): bool
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            return session_regenerate_id($deleteOldSession);
        }
        return true;
    }

    /**
     * Destruye completamente la sesión activa y borra la cookie del cliente.
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        self::$started = false;
    }

    /**
     * Almacena o recupera un mensaje flash temporal (disponible solo para la siguiente petición).
     */
    public static function flash(string $key, mixed $value = null): mixed
    {
        self::start();

        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }

        $flashValue = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $flashValue;
    }
}
