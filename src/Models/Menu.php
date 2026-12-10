<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo para la entidad `menu` (Planificación semanal de menús)
 */
class Menu extends BaseModel
{
    public const DIAS_SEMANA = [
        'Lunes',
        'Martes',
        'Miércoles',
        'Jueves',
        'Viernes',
        'Sábado',
        'Domingo'
    ];

    private MenuProducto $menuProductoModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->menuProductoModel = new MenuProducto($this->db);
    }

    /**
     * Retorna todos los menús semanales con el conteo de platos asignados.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllSemanales(): array
    {
        $sql = "SELECT m.id_menu, m.descripcion, m.dia_semana, m.activo,
                       COUNT(mp.id_producto) AS total_platos
                FROM menu m
                LEFT JOIN menu_producto mp ON m.id_menu = mp.id_menu
                GROUP BY m.id_menu, m.descripcion, m.dia_semana, m.activo
                ORDER BY FIELD(m.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Busca un menú por su ID primario.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_menu, descripcion, dia_semana, activo
             FROM menu
             WHERE id_menu = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Alias de findById.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        return $this->findById($id);
    }



    /**
     * Normaliza el nombre del día a formato canónico con tilde si aplica.
     */
    public static function normalizarDia(string $dia): string
    {
        $map = [
            'lunes'     => 'Lunes',
            'martes'    => 'Martes',
            'miercoles' => 'Miércoles',
            'miércoles' => 'Miércoles',
            'jueves'    => 'Jueves',
            'viernes'   => 'Viernes',
            'sabado'    => 'Sábado',
            'sábado'    => 'Sábado',
            'domingo'   => 'Domingo',
        ];
        $key = mb_strtolower(trim($dia), 'UTF-8');
        return $map[$key] ?? trim($dia);
    }

    /**
     * Obtiene el menú configurado para un día específico de la semana.
     *
     * @return array<string, mixed>|null
     */
    public function getByDia(string $diaSemana, bool $soloActivo = true): ?array
    {
        $diaSemana = self::normalizarDia($diaSemana);
        $this->validarDia($diaSemana);

        $sql = "SELECT id_menu, descripcion, dia_semana, activo
                FROM menu
                WHERE dia_semana = :dia";

        if ($soloActivo) {
            $sql .= " AND activo = 1";
        }

        $sql .= " ORDER BY id_menu DESC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':dia' => $diaSemana]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Obtiene directamente el listado de productos activos asignados al menú de un día.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerPlatosPorDia(string $diaSemana): array
    {
        $menu = $this->getByDia($diaSemana, soloActivo: true);
        if (!$menu) {
            return [];
        }
        return $this->getProductosByMenu((int)$menu['id_menu']);
    }

    /**
     * Crea un menú a partir de un arreglo de datos (compatible con suites de pruebas).
     *
     * @param array{descripcion: string, dia_semana: string, productos: array<int, int>} $data
     * @return int
     */
    public function create(array $data): int
    {
        $descripcion = (string)($data['descripcion'] ?? '');
        $diaSemana = (string)($data['dia_semana'] ?? '');
        $productos = (array)($data['productos'] ?? []);
        return $this->createWithProductos($descripcion, $diaSemana, $productos);
    }

    /**
     * Crea un menú para un día de la semana asociando atómicamente sus platos.
     *
     * @param string $descripcion Descripción del menú (ej: 'Menú Ejecutivo del Miércoles')
     * @param string $diaSemana Día de la semana ('Lunes' a 'Domingo')
     * @param array<int, int> $productoIds Arreglo con al menos un ID de producto activo
     * @return int ID del menú recién creado
     * @throws InvalidArgumentException Si la validación falla
     * @throws RuntimeException En caso de fallo transaccional
     */
    public function createWithProductos(string $descripcion, string $diaSemana, array $productoIds): int
    {
        $diaSemana = self::normalizarDia($diaSemana);
        $this->validarDia($diaSemana);
        $uniqueIds = $this->validarProductos($productoIds);

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO menu (descripcion, dia_semana, activo)
                 VALUES (:descripcion, :dia_semana, 1)"
            );

            $stmt->execute([
                ':descripcion' => trim($descripcion),
                ':dia_semana'  => $diaSemana,
            ]);

            $idMenu = (int)$this->db->lastInsertId();

            $stmtProd = $this->db->prepare(
                "INSERT INTO menu_producto (id_menu, id_producto)
                 VALUES (:id_menu, :id_producto)"
            );

            foreach ($uniqueIds as $idProd) {
                $stmtProd->execute([
                    ':id_menu'     => $idMenu,
                    ':id_producto' => $idProd,
                ]);
            }

            $this->db->commit();
            return $idMenu;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException("Error al crear menú con productos: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Actualiza la descripción, día y lista de platos asociados a un menú bajo transacción atómica.
     *
     * @param int $idMenu ID del menú a actualizar
     * @param string $descripcion Nueva descripción
     * @param string $diaSemana Día asignado
     * @param array<int, int> $productoIds Nueva lista de productos asociados
     * @return bool
     */
    public function updateWithProductos(int $idMenu, string $descripcion, string $diaSemana, array $productoIds): bool
    {
        $diaSemana = self::normalizarDia($diaSemana);
        $this->validarDia($diaSemana);
        $uniqueIds = $this->validarProductos($productoIds);

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE menu SET descripcion = :descripcion, dia_semana = :dia_semana WHERE id_menu = :id"
            );
            $stmt->execute([
                ':id'          => $idMenu,
                ':descripcion' => trim($descripcion),
                ':dia_semana'  => $diaSemana,
            ]);

            // Reemplazar asociaciones existentes
            $stmtDelete = $this->db->prepare("DELETE FROM menu_producto WHERE id_menu = :id");
            $stmtDelete->execute([':id' => $idMenu]);

            $stmtInsert = $this->db->prepare(
                "INSERT INTO menu_producto (id_menu, id_producto)
                 VALUES (:id_menu, :id_producto)"
            );

            foreach ($uniqueIds as $idProd) {
                $stmtInsert->execute([
                    ':id_menu'     => $idMenu,
                    ':id_producto' => $idProd,
                ]);
            }

            $this->db->commit();
            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException("Error al actualizar menú con productos: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Retorna los productos asociados al menú.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getProductosByMenu(int $idMenu): array
    {
        return $this->menuProductoModel->getProductosByMenu($idMenu);
    }

    /**
     * Cambia el estado de activación de un menú.
     */
    public function toggleActivo(int $idMenu, bool $activo): bool
    {
        $stmt = $this->db->prepare("UPDATE menu SET activo = :activo WHERE id_menu = :id");
        return $stmt->execute([
            ':id'     => $idMenu,
            ':activo' => $activo ? 1 : 0
        ]);
    }

    /**
     * Valida que el día de la semana sea parte del ENUM oficial.
     */
    private function validarDia(string $dia): void
    {
        if (!in_array($dia, self::DIAS_SEMANA, true)) {
            throw new InvalidArgumentException(
                "Día de la semana inválido [{$dia}]. Debe ser uno de: " . implode(', ', self::DIAS_SEMANA)
            );
        }
    }

    /**
     * Valida y deduplica la lista de productos asignados.
     *
     * @param array<int, mixed> $productoIds
     * @return array<int, int>
     */
    private function validarProductos(array $productoIds): array
    {
        $clean = array_values(array_filter(array_unique(array_map('intval', $productoIds)), fn($id) => $id > 0));

        if (empty($clean)) {
            throw new InvalidArgumentException(
                "Un menú debe tener asociado al menos un plato o bebida."
            );
        }

        return $clean;
    }
}
