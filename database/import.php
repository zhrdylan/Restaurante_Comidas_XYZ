<?php
declare(strict_types=1);

use App\Config\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $connection = Database::getConnection();
    $schema = file_get_contents(__DIR__ . '/schema-tidb.sql');
    if ($schema === false) {
        throw new RuntimeException('No se pudo leer el esquema de TiDB.');
    }

    foreach (explode(';', $schema) as $statement) {
        if (trim($statement) !== '') {
            $connection->exec($statement);
        }
    }

    $roles = (int) $connection->query('SELECT COUNT(*) FROM rol WHERE id_rol IN (1, 2)')->fetchColumn();
    $users = (int) $connection->query('SELECT COUNT(*) FROM usuario WHERE activo = 1')->fetchColumn();
    fwrite(STDERR, "Comidas XYZ schema imported. Roles: {$roles}. Active users: {$users}.\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'Comidas XYZ schema import failed: ' . $error->getMessage() . "\n");
    exit(1);
}
