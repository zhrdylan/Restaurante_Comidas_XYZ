<?php
declare(strict_types=1);

namespace App\Config;

/**
 * Cargador y gestor de variables de entorno desde archivos .env
 */
class Env
{
    /**
     * @var array<string, bool> Rutas de archivos .env ya cargados
     */
    private static array $loadedPaths = [];

    /**
     * Carga y parsea un archivo de variables de entorno.
     *
     * @param string $path Ruta al archivo .env
     * @param bool $force Si es true, fuerza la recarga aunque ya se haya leído
     */
    public static function load(string $path, bool $force = false): void
    {
        if (!$force && isset(self::$loadedPaths[$path])) {
            return;
        }

        if (!file_exists($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Quitar comillas dobles o simples que envuelven el valor
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = trim(substr($value, 1, -1));
            }

            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        self::$loadedPaths[$path] = true;
    }

    /**
     * Obtiene el valor de una variable de entorno.
     *
     * @param string $key Clave de la variable
     * @param mixed $default Valor de fallback si no existe
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        if (array_key_exists($key, $_SERVER)) {
            return $_SERVER[$key];
        }

        $val = getenv($key);
        if ($val !== false) {
            return $val;
        }

        return $default;
    }

    /**
     * Determina si una variable de entorno está definida.
     */
    public static function has(string $key): bool
    {
        return array_key_exists($key, $_ENV) ||
               array_key_exists($key, $_SERVER) ||
               getenv($key) !== false;
    }

    /**
     * Obtiene el valor casteado a booleano.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $val = self::get($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower((string)$val), ['true', '1', 'yes', 'on'], true);
    }

    /**
     * Obtiene el valor casteado a entero.
     */
    public static function getInt(string $key, int $default = 0): int
    {
        $val = self::get($key);
        return $val !== null ? (int)$val : $default;
    }
}
