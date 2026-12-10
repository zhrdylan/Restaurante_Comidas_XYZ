<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;

/**
 * Modelo para la entidad `producto` (Catálogo de platos y bebidas)
 */
class Producto extends BaseModel
{
    public const COSTO_MAXIMO = 99999999.99;
    public const TIEMPO_MAXIMO = 4294967295;

    /**
     * Calcula con exactitud financiera el Costo Después de IVA.
     * Fórmula oficial: costo_despues_iva = round(costo_antes_iva * (1 + %iva / 100), 2, PHP_ROUND_HALF_UP)
     */
    public static function calcularCostoDespuesIva(float $costoAntesIva, float $porcentajeIva): float
    {
        if (!is_finite($costoAntesIva) || $costoAntesIva < 0.01 || $costoAntesIva > self::COSTO_MAXIMO
            || round($costoAntesIva, 2) !== $costoAntesIva) {
            throw new InvalidArgumentException("El costo antes de IVA debe estar entre 0.01 y 99,999,999.99, con hasta dos decimales.");
        }
        if (!is_finite($porcentajeIva) || $porcentajeIva < 0 || $porcentajeIva > 100
            || round($porcentajeIva, 2) !== $porcentajeIva) {
            throw new InvalidArgumentException("El porcentaje de IVA debe estar entre 0 y 100, con hasta dos decimales.");
        }

        $costoCentavos = (int)round($costoAntesIva * 100);
        $ivaCentesimas = (int)round($porcentajeIva * 100);
        // Sumar medio centavo antes de la división entera aplica el redondeo hacia arriba en los empates.
        $totalCentavos = intdiv($costoCentavos * (10000 + $ivaCentesimas) + 5000, 10000);
        $total = $totalCentavos / 100;
        if ($total > self::COSTO_MAXIMO) {
            throw new InvalidArgumentException("El costo después de IVA no puede superar 99,999,999.99.");
        }

        return $total;
    }

    /**
     * Obtiene el listado de productos registrados en el catálogo.
     *
     * @param bool $soloActivos Si es true, filtra únicamente productos con activo = 1
     * @return array<int, array<string, mixed>>
     */
    public function getAll(bool $soloActivos = false): array
    {
        $sql = "SELECT id_producto, codigo_unico, nombre, costo_antes_iva, porcentaje_iva,
                       costo_despues_iva, tiempo_preparacion, descripcion, activo
                FROM producto";

        if ($soloActivos) {
            $sql .= " WHERE activo = 1";
        }

        $sql .= " ORDER BY nombre ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene productos con paginación, búsqueda opcional y conteo total.
     *
     * @param int $pagina Número de página (1-based)
     * @param int $porPagina Cantidad de ítems por página
     * @param string|null $busqueda Término de búsqueda opcional por código o nombre
     * @param bool|null $soloActivos Si es true filtra activos, false inactivos, null todos
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     total: int,
     *     pagina_actual: int,
     *     total_paginas: int,
     *     por_pagina: int,
     *     desde: int,
     *     hasta: int
     * }
     */
    public function obtenerPaginados(int $pagina = 1, int $porPagina = 8, ?string $busqueda = null, ?bool $soloActivos = null): array
    {
        $pagina = max(1, $pagina);
        $porPagina = max(1, min(100, $porPagina));
        $offset = ($pagina - 1) * $porPagina;

        $conditions = [];
        $params = [];

        if ($soloActivos !== null) {
            $conditions[] = "activo = :activo";
            $params[':activo'] = $soloActivos ? 1 : 0;
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            $conditions[] = "(nombre LIKE :busq1 OR codigo_unico LIKE :busq2)";
            $term = '%' . trim($busqueda) . '%';
            $params[':busq1'] = $term;
            $params[':busq2'] = $term;
        }

        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

        // 1. Conteo total
        $countSql = "SELECT COUNT(*) FROM producto" . $whereClause;
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPaginas = max(1, (int)ceil($total / $porPagina));
        if ($pagina > $totalPaginas && $total > 0) {
            $pagina = $totalPaginas;
            $offset = ($pagina - 1) * $porPagina;
        }

        // 2. Registros paginados
        $sql = "SELECT id_producto, codigo_unico, nombre, costo_antes_iva, porcentaje_iva,
                       costo_despues_iva, tiempo_preparacion, descripcion, activo
                FROM producto" . $whereClause . "
                ORDER BY nombre ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $porPagina, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();

        $desde = $total > 0 ? $offset + 1 : 0;
        $hasta = min($offset + $porPagina, $total);

        return [
            'items'         => $items,
            'total'         => $total,
            'pagina_actual' => $pagina,
            'total_paginas' => $totalPaginas,
            'por_pagina'    => $porPagina,
            'desde'         => $desde,
            'hasta'         => $hasta,
        ];
    }

    /**
     * Busca un producto por su clave primaria.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_producto, codigo_unico, nombre, costo_antes_iva, porcentaje_iva,
                    costo_despues_iva, tiempo_preparacion, descripcion, activo
             FROM producto
             WHERE id_producto = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca un producto por su código único de catálogo.
     *
     * @return array<string, mixed>|null
     */
    public function findByCodigo(string $codigo): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_producto, codigo_unico, nombre, costo_antes_iva, porcentaje_iva,
                    costo_despues_iva, tiempo_preparacion, descripcion, activo
             FROM producto
             WHERE codigo_unico = :codigo
             LIMIT 1"
        );
        $stmt->execute([':codigo' => $codigo]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Registra un nuevo producto en el catálogo garantizando validación y cálculo exacto de IVA.
     *
     * @param array{
     *     codigo_unico: string,
     *     nombre: string,
     *     costo_antes_iva: float,
     *     porcentaje_iva: float,
     *     tiempo_preparacion: int,
     *     descripcion: string,
     *     activo?: bool
     * } $data
     * @return int ID del producto insertado
     */
    public function create(array $data): int
    {
        $this->validarDatos($data);

        $costoAntesIva = (float)$data['costo_antes_iva'];
        $porcentajeIva = (float)$data['porcentaje_iva'];
        $costoDespuesIva = self::calcularCostoDespuesIva($costoAntesIva, $porcentajeIva);
        $activo = isset($data['activo']) ? ($data['activo'] ? 1 : 0) : 1;

        $stmt = $this->db->prepare(
            "INSERT INTO producto (
                codigo_unico, nombre, costo_antes_iva, porcentaje_iva,
                costo_despues_iva, tiempo_preparacion, descripcion, activo
             ) VALUES (
                :codigo_unico, :nombre, :costo_antes_iva, :porcentaje_iva,
                :costo_despues_iva, :tiempo_preparacion, :descripcion, :activo
             )"
        );

        $stmt->execute([
            ':codigo_unico'       => trim($data['codigo_unico']),
            ':nombre'             => trim($data['nombre']),
            ':costo_antes_iva'    => $costoAntesIva,
            ':porcentaje_iva'     => $porcentajeIva,
            ':costo_despues_iva'  => $costoDespuesIva,
            ':tiempo_preparacion' => (int)$data['tiempo_preparacion'],
            ':descripcion'        => trim($data['descripcion']),
            ':activo'             => $activo,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Actualiza los atributos de un producto existente.
     *
     * @param int $id ID del producto a modificar
     * @param array<string, mixed> $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $actual = $this->findById($id);
        if (!$actual) {
            return false;
        }

        if (empty($data['codigo_unico'])) {
            $data['codigo_unico'] = $actual['codigo_unico'];
        }

        $this->validarDatos($data);

        $costoAntesIva = (float)$data['costo_antes_iva'];
        $porcentajeIva = (float)$data['porcentaje_iva'];
        $costoDespuesIva = self::calcularCostoDespuesIva($costoAntesIva, $porcentajeIva);
        $activo = isset($data['activo']) ? ($data['activo'] ? 1 : 0) : (int)$actual['activo'];

        $stmt = $this->db->prepare(
            "UPDATE producto SET
                codigo_unico = :codigo_unico,
                nombre = :nombre,
                costo_antes_iva = :costo_antes_iva,
                porcentaje_iva = :porcentaje_iva,
                costo_despues_iva = :costo_despues_iva,
                tiempo_preparacion = :tiempo_preparacion,
                descripcion = :descripcion,
                activo = :activo
             WHERE id_producto = :id"
        );

        return $stmt->execute([
            ':id'                 => $id,
            ':codigo_unico'       => trim($data['codigo_unico']),
            ':nombre'             => trim($data['nombre']),
            ':costo_antes_iva'    => $costoAntesIva,
            ':porcentaje_iva'     => $porcentajeIva,
            ':costo_despues_iva'  => $costoDespuesIva,
            ':tiempo_preparacion' => (int)$data['tiempo_preparacion'],
            ':descripcion'        => trim((string)($data['descripcion'] ?? '')),
            ':activo'             => $activo,
        ]);
    }

    /**
     * Inhabilita o activa un producto (borrado lógico / soft-delete).
     */
    public function toggleActivo(int $id, bool $activo): bool
    {
        $stmt = $this->db->prepare("UPDATE producto SET activo = :activo WHERE id_producto = :id");
        return $stmt->execute([
            ':id'     => $id,
            ':activo' => $activo ? 1 : 0
        ]);
    }

    /**
     * Valida la integridad de los datos de entrada según las restricciones de negocio.
     */
    private function validarDatos(array $data): void
    {
        if (empty(trim((string)($data['codigo_unico'] ?? '')))) {
            throw new InvalidArgumentException("El código único del producto es obligatorio.");
        }

        if (empty(trim((string)($data['nombre'] ?? '')))) {
            throw new InvalidArgumentException("El nombre del plato o bebida es obligatorio.");
        }

        $tiempo = (int)($data['tiempo_preparacion'] ?? 0);
        if ($tiempo < 1 || $tiempo > self::TIEMPO_MAXIMO) {
            throw new InvalidArgumentException("El tiempo de preparación debe estar entre 1 y 4,294,967,295 minutos.");
        }
    }
}
