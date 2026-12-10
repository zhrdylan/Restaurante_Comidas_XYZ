<?php
declare(strict_types=1);

namespace App\Models;

use App\Utils\UuidHelper;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo para la entidad `factura` (Liquidación transaccional con Impoconsumo 8% y UUID v4)
 */
class Factura extends BaseModel
{
    public const PORCENTAJE_IMPOCONSUMO = 8.00;

    private DetalleFactura $detalleModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->detalleModel = new DetalleFactura($this->db);
    }

    /**
     * Calcula los totales financieros exactos de una orden de consumo.
     *
     * @param array<int, array{id_producto?: int, valor_unitario: float, cantidad: int}> $items
     * @return array{
     *     subtotal: float,
     *     porcentaje_impoconsumo: float,
     *     valor_impoconsumo: float,
     *     total_pagar: float,
     *     items_calculados: array<int, array{id_producto: int, valor_unitario: float, cantidad: int, valor_total: float}>
     * }
     */
    public static function calcularTotales(array $items): array
    {
        if (empty($items)) {
            throw new InvalidArgumentException("No se puede liquidar una orden sin platos o bebidas seleccionadas.");
        }

        $subtotal = 0.00;
        $itemsCalculados = [];

        foreach ($items as $index => $item) {
            $valorUnitario = round((float)($item['valor_unitario'] ?? 0), 2, PHP_ROUND_HALF_UP);
            $cantidad = (int)($item['cantidad'] ?? 0);
            $idProducto = (int)($item['id_producto'] ?? 0);

            if ($valorUnitario <= 0) {
                throw new InvalidArgumentException("El valor unitario del ítem #{$index} debe ser mayor a cero.");
            }
            if ($cantidad < 1) {
                throw new InvalidArgumentException("La cantidad del ítem #{$index} debe ser de al menos 1 unidad.");
            }

            $valorTotalLinea = round($valorUnitario * $cantidad, 2, PHP_ROUND_HALF_UP);
            $subtotal += $valorTotalLinea;

            $itemsCalculados[] = [
                'id_producto'    => $idProducto,
                'valor_unitario' => $valorUnitario,
                'cantidad'       => $cantidad,
                'valor_total'    => $valorTotalLinea
            ];
        }

        $subtotal = round($subtotal, 2, PHP_ROUND_HALF_UP);
        $valorImpoconsumo = round($subtotal * (self::PORCENTAJE_IMPOCONSUMO / 100), 2, PHP_ROUND_HALF_UP);
        $totalPagar = round($subtotal + $valorImpoconsumo, 2, PHP_ROUND_HALF_UP);

        return [
            'subtotal'               => $subtotal,
            'porcentaje_impoconsumo' => self::PORCENTAJE_IMPOCONSUMO,
            'valor_impoconsumo'      => $valorImpoconsumo,
            'total_pagar'            => $totalPagar,
            'items_calculados'       => $itemsCalculados
        ];
    }

    /**
     * Emite una factura completa de forma atómica bajo ACID.
     * Congela el precio unitario vigente e inserta los renglones en `detalle_factura`.
     *
     * @param int $idCliente ID del cliente receptor
     * @param int $idUsuario ID del operario de facturación en sesión
     * @param array<int, array{id_producto: int, valor_unitario: float, cantidad: int}> $items
     * @return array{id_factura: int, uuid_factura: string, total_pagar: float, subtotal: float, valor_impoconsumo: float, fecha_emision: string}
     * @throws RuntimeException En caso de fallo transaccional
     */
    public function emitirFactura(int $idCliente, int $idUsuario, array $items): array
    {
        $calculo = self::calcularTotales($items);
        $uuid = UuidHelper::generate();

        $this->db->beginTransaction();

        try {
            // 1. Inserción del encabezado en tabla `factura`
            $sqlFactura = "INSERT INTO factura (
                uuid_factura, id_cliente, id_usuario, fecha_emision,
                subtotal, porcentaje_impoconsumo, valor_impoconsumo, total_pagar
            ) VALUES (
                :uuid, :id_cliente, :id_usuario, NOW(),
                :subtotal, :porcentaje_impoconsumo, :valor_impoconsumo, :total_pagar
            )";

            $stmtFactura = $this->db->prepare($sqlFactura);
            $stmtFactura->execute([
                ':uuid'                   => $uuid,
                ':id_cliente'             => $idCliente,
                ':id_usuario'             => $idUsuario,
                ':subtotal'               => $calculo['subtotal'],
                ':porcentaje_impoconsumo' => $calculo['porcentaje_impoconsumo'],
                ':valor_impoconsumo'      => $calculo['valor_impoconsumo'],
                ':total_pagar'            => $calculo['total_pagar']
            ]);

            $idFactura = (int)$this->db->lastInsertId();

            // 2. Inserción de cada renglón en tabla `detalle_factura`
            $sqlDetalle = "INSERT INTO detalle_factura (
                id_factura, id_producto, valor_unitario, cantidad, valor_total
            ) VALUES (
                :id_factura, :id_producto, :valor_unitario, :cantidad, :valor_total
            )";

            $stmtDetalle = $this->db->prepare($sqlDetalle);

            foreach ($calculo['items_calculados'] as $linea) {
                if ($linea['id_producto'] <= 0) {
                    throw new InvalidArgumentException("ID de producto inválido en el detalle de la factura.");
                }

                $stmtDetalle->execute([
                    ':id_factura'    => $idFactura,
                    ':id_producto'   => $linea['id_producto'],
                    ':valor_unitario'=> $linea['valor_unitario'],
                    ':cantidad'      => $linea['cantidad'],
                    ':valor_total'   => $linea['valor_total']
                ]);
            }

            // 3. Confirmación atómica definitiva
            $this->db->commit();

            return [
                'id_factura'        => $idFactura,
                'uuid_factura'      => $uuid,
                'subtotal'          => $calculo['subtotal'],
                'porcentaje_impoconsumo' => $calculo['porcentaje_impoconsumo'],
                'valor_impoconsumo' => $calculo['valor_impoconsumo'],
                'total_pagar'       => $calculo['total_pagar'],
                'fecha_emision'     => date('Y-m-d H:i:s')
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Fallo transaccional al emitir factura: " . $e->getMessage());
            throw new RuntimeException("Error en la liquidación de la factura: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Busca una factura por su código universal único UUID.
     *
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT f.id_factura, f.uuid_factura, f.id_cliente, f.id_usuario, f.fecha_emision,
                    f.subtotal, f.porcentaje_impoconsumo, f.valor_impoconsumo, f.total_pagar,
                    c.nombre AS cliente_nombre, c.tipo_identificacion, c.numero_identificacion,
                    c.telefono_celular, u.nombre_completo AS usuario_nombre, u.username AS usuario_username
             FROM factura f
             INNER JOIN cliente c ON f.id_cliente = c.id_cliente
             INNER JOIN usuario u ON f.id_usuario = u.id_usuario
             WHERE f.uuid_factura = :uuid
             LIMIT 1"
        );

        $stmt->execute([':uuid' => trim($uuid)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca una factura por su clave primaria numérica.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT f.id_factura, f.uuid_factura, f.id_cliente, f.id_usuario, f.fecha_emision,
                    f.subtotal, f.porcentaje_impoconsumo, f.valor_impoconsumo, f.total_pagar,
                    c.nombre AS cliente_nombre, c.tipo_identificacion, c.numero_identificacion,
                    c.telefono_celular, u.nombre_completo AS usuario_nombre
             FROM factura f
             INNER JOIN cliente c ON f.id_cliente = c.id_cliente
             INNER JOIN usuario u ON f.id_usuario = u.id_usuario
             WHERE f.id_factura = :id
             LIMIT 1"
        );

        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtiene los renglones asociados a la factura.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDetalles(int $idFactura): array
    {
        return $this->detalleModel->getByFactura($idFactura);
    }

    /**
     * Obtiene una estructura consolidada con la cabecera y los renglones de la factura por UUID.
     *
     * @return array{factura: array<string, mixed>, items: array<int, array<string, mixed>>}|null
     */
    public function obtenerDetallePorUuid(string $uuid): ?array
    {
        $factura = $this->findByUuid($uuid);
        if (!$factura) {
            return null;
        }

        $items = $this->getDetalles((int)$factura['id_factura']);

        return [
            'factura' => $factura,
            'items'   => $items
        ];
    }
}
