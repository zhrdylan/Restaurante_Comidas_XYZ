<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;

/**
 * Modelo para la entidad `detalle_factura` (Renglones de consumo con precio congelado)
 */
class DetalleFactura extends BaseModel
{
    /**
     * Registra un renglón de detalle dentro de una factura emitida.
     */
    public function create(int $idFactura, int $idProducto, float $valorUnitario, int $cantidad, float $valorTotal): int
    {
        if ($valorUnitario <= 0) {
            throw new InvalidArgumentException("El valor unitario del renglón debe ser mayor a cero.");
        }
        if ($cantidad < 1) {
            throw new InvalidArgumentException("La cantidad debe ser de al menos 1 unidad.");
        }

        $stmt = $this->db->prepare(
            "INSERT INTO detalle_factura (id_factura, id_producto, valor_unitario, cantidad, valor_total)
             VALUES (:id_factura, :id_producto, :valor_unitario, :cantidad, :valor_total)"
        );

        $stmt->execute([
            ':id_factura'    => $idFactura,
            ':id_producto'   => $idProducto,
            ':valor_unitario'=> round($valorUnitario, 2, PHP_ROUND_HALF_UP),
            ':cantidad'      => $cantidad,
            ':valor_total'   => round($valorTotal, 2, PHP_ROUND_HALF_UP),
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Obtiene todos los renglones de consumo asociados a una factura.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByFactura(int $idFactura): array
    {
        $stmt = $this->db->prepare(
            "SELECT df.id_detalle, df.id_factura, df.id_producto, df.valor_unitario,
                    df.cantidad, df.valor_total, p.codigo_unico, p.nombre AS producto_nombre,
                    p.descripcion AS producto_descripcion
             FROM detalle_factura df
             INNER JOIN producto p ON df.id_producto = p.id_producto
             WHERE df.id_factura = :id_factura
             ORDER BY df.id_detalle ASC"
        );

        $stmt->execute([':id_factura' => $idFactura]);
        return $stmt->fetchAll();
    }
}
