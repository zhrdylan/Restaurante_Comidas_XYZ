<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Modelo para la tabla asociativa N:M `menu_producto`
 */
class MenuProducto extends BaseModel
{
    /**
     * Asocia un producto a un menú, evitando duplicados.
     */
    public function asociar(int $idMenu, int $idProducto): bool
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO menu_producto (id_menu, id_producto)
             VALUES (:id_menu, :id_producto)"
        );

        return $stmt->execute([
            ':id_menu'     => $idMenu,
            ':id_producto' => $idProducto,
        ]);
    }

    /**
     * Remueve todas las asociaciones de productos para un menú dado.
     */
    public function desasociarTodos(int $idMenu): bool
    {
        $stmt = $this->db->prepare("DELETE FROM menu_producto WHERE id_menu = :id_menu");
        return $stmt->execute([':id_menu' => $idMenu]);
    }

    /**
     * Remueve la asociación de un producto específico dentro de un menú.
     */
    public function desasociar(int $idMenu, int $idProducto): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM menu_producto WHERE id_menu = :id_menu AND id_producto = :id_producto"
        );
        return $stmt->execute([
            ':id_menu'     => $idMenu,
            ':id_producto' => $idProducto,
        ]);
    }

    /**
     * Obtiene el listado completo de productos vinculados a un menú específico.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getProductosByMenu(int $idMenu): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id_producto, p.codigo_unico, p.nombre, p.costo_antes_iva,
                    p.porcentaje_iva, p.costo_despues_iva, p.tiempo_preparacion,
                    p.descripcion, p.activo
             FROM producto p
             INNER JOIN menu_producto mp ON p.id_producto = mp.id_producto
             WHERE mp.id_menu = :id_menu
             ORDER BY p.nombre ASC"
        );

        $stmt->execute([':id_menu' => $idMenu]);
        return $stmt->fetchAll();
    }
}
