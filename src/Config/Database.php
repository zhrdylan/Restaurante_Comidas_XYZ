<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Conexión a Base de Datos Singleton PDO para MySQL 9.x
 * Garantiza sentencias preparadas nativas (Cero SQL Injection) y charset utf8mb4
 */
class Database
{
    private static ?PDO $instance = null;

    /**
     * Constructor privado para prevenir instanciación externa (Singleton)
     */
    private function __construct()
    {
    }

    /**
     * Prevenir clonación de la instancia
     */
    private function __clone()
    {
    }

    /**
     * Prevenir deserialización de la instancia
     */
    public function __wakeup()
    {
        throw new RuntimeException("No se puede deserializar una conexión Singleton a la base de datos.");
    }

    /**
     * Retorna la única instancia de la conexión PDO.
     *
     * @return PDO
     * @throws RuntimeException En caso de fallo de conexión
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = (string)Env::get('DB_HOST', 'localhost');
            $port = Env::getInt('DB_PORT', 3306);
            $dbname = (string)Env::get('DB_DATABASE', 'comidas_xyz');
            $user = (string)Env::get('DB_USERNAME', 'root');
            $pass = (string)Env::get('DB_PASSWORD', '');
            $charset = (string)Env::get('DB_CHARSET', 'utf8mb4');

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT           => 5,
            ];

            $ca = Env::get('DB_SSL_CA');
            if (is_string($ca) && $ca !== '') {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }

            try {
                $connection = new PDO($dsn, $user, $pass, $options);
                $connection->exec("SET time_zone = '-05:00'");
                self::$instance = $connection;
            } catch (PDOException $e) {
                error_log("Error fatal de conexión PDO MySQL: " . $e->getMessage());
                throw new RuntimeException(
                    "No fue posible conectar con el servidor de base de datos MySQL: " . $e->getMessage(),
                    (int)$e->getCode(),
                    $e
                );
            }
        }

        return self::$instance;
    }

    /**
     * Permite reiniciar la conexión en memoria (útil en suites de pruebas).
     */
    public static function resetConnection(): void
    {
        self::$instance = null;
    }

    /**
     * Permite inyectar una instancia de conexión PDO (útil para tests o mocks).
     */
    public static function setConnection(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }
}
