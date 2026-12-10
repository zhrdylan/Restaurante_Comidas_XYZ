<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Modelo para la entidad `rol` (Perfiles de acceso RBAC)
 */
class Rol extends BaseModel
{
    public const ADMIN_ID = 1;
    public const OPERARIO_ID = 2;

    /**
     * Retorna todos los roles del sistema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT id_rol, nombre_rol, descripcion FROM rol ORDER BY id_rol ASC");
        return $stmt->fetchAll();
    }

    /**
     * Busca un rol por su ID primario.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id_rol, nombre_rol, descripcion FROM rol WHERE id_rol = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
