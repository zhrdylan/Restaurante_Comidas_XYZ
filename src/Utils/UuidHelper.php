<?php
declare(strict_types=1);

namespace App\Utils;

/**
 * Generador y validador de Identificadores Únicos Universales (UUID v4) RFC 4122
 */
class UuidHelper
{
    /**
     * Genera un UUID v4 criptográficamente seguro en minúsculas conforme al estándar RFC 4122.
     *
     * @return string Cadena de 36 caracteres formateada (ej: 4a9b2c81-8e31-4b19-9130-9b51fa862301)
     */
    public static function generate(): string
    {
        $data = random_bytes(16);

        // Establecer versión 4 (0100 en los 4 bits más significativos del byte 6)
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);

        // Establecer variante RFC 4122 (10 en los 2 bits más significativos del byte 8: 0x80, 0x90, 0xa0, 0xb0)
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Valida si una cadena cumple con la sintaxis de un UUID v4 válido según RFC 4122.
     */
    public static function isValid(string $uuid): bool
    {
        return preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $uuid
        ) === 1;
    }
}
