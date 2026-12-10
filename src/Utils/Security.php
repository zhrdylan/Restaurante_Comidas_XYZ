<?php
declare(strict_types=1);

namespace App\Utils;

/**
 * Utilidades transversales de seguridad: hashing de contraseñas, CSRF y sanitización XSS
 */
class Security
{
    /**
     * Genera un hash criptográfico de contraseña con BCRYPT.
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verifica una contraseña en texto plano contra un hash BCRYPT.
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Genera un token CSRF seguro.
     */
    public static function generateCsrfToken(): string
    {
        return Csrf::generateToken();
    }

    /**
     * Valida un token CSRF.
     */
    public static function validateCsrfToken(?string $token): bool
    {
        return Csrf::validateToken($token);
    }

    /**
     * Escapa caracteres especiales para evitar ataques XSS en vistas HTML.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
