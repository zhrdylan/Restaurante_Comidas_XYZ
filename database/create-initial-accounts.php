<?php
declare(strict_types=1);

use App\Config\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';

$accounts = [
    ['admin', 'Administrador', 1, getenv('INITIAL_ADMIN_HASH')],
    ['operario', 'Operario de facturación', 2, getenv('INITIAL_OPERARIO_HASH')],
];

foreach ($accounts as [$username, , , $hash]) {
    if (!is_string($hash) || password_get_info($hash)['algoName'] !== 'bcrypt') {
        fwrite(STDERR, "Missing bcrypt hash for {$username}.\n");
        exit(1);
    }
}

$database = Database::getConnection();
try {
    $database->beginTransaction();
    $insert = $database->prepare(
        'INSERT INTO usuario (username, nombre_completo, id_rol, password_hash, activo)
         VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE id_usuario = id_usuario'
    );
    $read = $database->prepare('SELECT id_rol, password_hash, activo FROM usuario WHERE username = ?');

    foreach ($accounts as [$username, $name, $role, $hash]) {
        $insert->execute([$username, $name, $role, $hash]);
        $read->execute([$username]);
        $account = $read->fetch();
        if (!$account || (int) $account['id_rol'] !== $role || (int) $account['activo'] !== 1
            || !hash_equals($hash, $account['password_hash'])) {
            throw new RuntimeException("The existing account {$username} does not match the requested setup.");
        }
    }

    $database->commit();
    fwrite(STDERR, "Comidas XYZ: admin and operario are active with roles 1 and 2.\n");
} catch (Throwable $error) {
    if ($database->inTransaction()) {
        $database->rollBack();
    }
    fwrite(STDERR, 'Comidas XYZ account setup failed: ' . $error->getMessage() . "\n");
    exit(1);
}
