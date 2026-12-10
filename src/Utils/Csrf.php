<?php
declare(strict_types=1);

namespace App\Utils;

/**
 * Gestor de tokens anti-CSRF para protección de formularios y peticiones mutables
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Genera un nuevo token criptográfico seguro y lo guarda en la sesión.
     */
    public static function generateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::SESSION_KEY, $token);
        return $token;
    }

    /**
     * Obtiene el token CSRF activo o genera uno nuevo si no existe.
     */
    public static function getToken(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || empty($token)) {
            return self::generateToken();
        }
        return $token;
    }

    /**
     * Valida si el token proporcionado coincide de forma segura con el de la sesión.
     */
    public static function validateToken(?string $token): bool
    {
        if (empty($token)) {
            return false;
        }

        $sessionToken = Session::get(self::SESSION_KEY);
        if (!is_string($sessionToken) || empty($sessionToken)) {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    /**
     * Genera el campo oculto HTML listo para incrustar en formularios.
     */
    public static function inputField(): string
    {
        $token = htmlspecialchars(self::getToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}
