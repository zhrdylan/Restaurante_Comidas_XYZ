<?php
declare(strict_types=1);

namespace App\Models;

use App\Utils\Security;
use PDO;

/**
 * Modelo para la entidad `usuario` (Cuentas y autenticación en el restaurante)
 */
class Usuario extends BaseModel
{
    /**
     * Busca un usuario activo o inactivo por su nombre de usuario único.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario, u.id_rol, u.nombre_completo, u.username, u.password_hash, u.activo, r.nombre_rol
             FROM usuario u
             INNER JOIN rol r ON u.id_rol = r.id_rol
             WHERE u.username = :username
             LIMIT 1"
        );
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Busca un usuario por su identificador primario.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario, u.id_rol, u.nombre_completo, u.username, u.activo, r.nombre_rol
             FROM usuario u
             INNER JOIN rol r ON u.id_rol = r.id_rol
             WHERE u.id_usuario = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Autentica credenciales de usuario contra BCRYPT y verifica estado activo.
     *
     * @param string $username Nombre de usuario
     * @param string $password Contraseña en texto plano
     * @return array<string, mixed>|null Retorna los datos del usuario si es válido, null en caso contrario
     */
    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->findByUsername($username);

        if (!$user) {
            return null;
        }

        // Verificar que el usuario se encuentre activo
        if ((int)$user['activo'] !== 1) {
            return null;
        }

        // Verificar hash de contraseña
        if (!Security::verifyPassword($password, (string)$user['password_hash'])) {
            return null;
        }

        // No exponer el hash en memoria de sesión
        unset($user['password_hash']);

        return $user;
    }

    /**
     * Crea un nuevo registro de usuario en la base de datos.
     *
     * @param array{id_rol: int, nombre_completo: string, username: string, password: string, activo?: bool} $data
     * @return int ID del usuario recién insertado
     */
    public function create(array $data): int
    {
        $passwordHash = Security::hashPassword($data['password']);
        $activo = isset($data['activo']) ? ($data['activo'] ? 1 : 0) : 1;

        $stmt = $this->db->prepare(
            "INSERT INTO usuario (id_rol, nombre_completo, username, password_hash, activo)
             VALUES (:id_rol, :nombre_completo, :username, :password_hash, :activo)"
        );

        $stmt->execute([
            ':id_rol'          => $data['id_rol'],
            ':nombre_completo' => $data['nombre_completo'],
            ':username'        => $data['username'],
            ':password_hash'   => $passwordHash,
            ':activo'          => $activo,
        ]);

        return (int)$this->db->lastInsertId();
    }
}
