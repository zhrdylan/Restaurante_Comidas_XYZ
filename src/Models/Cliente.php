<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;

/**
 * Modelo para la entidad `cliente` (Receptores de facturación)
 */
class Cliente extends BaseModel
{
    public const TIPOS_IDENTIFICACION = ['CC', 'CE', 'NIT', 'TI', 'PP'];

    /**
     * Busca un cliente por su clave primaria.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_cliente, nombre, tipo_identificacion, numero_identificacion, telefono_celular
             FROM cliente
             WHERE id_cliente = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca un cliente por tipo y número de documento (Unique index).
     *
     * @return array<string, mixed>|null
     */
    public function findByDocumento(string $tipo, string $numero): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_cliente, nombre, tipo_identificacion, numero_identificacion, telefono_celular
             FROM cliente
             WHERE tipo_identificacion = :tipo AND numero_identificacion = :num
             LIMIT 1"
        );
        $stmt->execute([
            ':tipo' => strtoupper(trim($tipo)),
            ':num'  => trim($numero)
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca un cliente por número de documento o por tipo y número.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorDocumento(string $documentoOTipo, ?string $numero = null): ?array
    {
        if ($numero !== null) {
            return $this->findByDocumento($documentoOTipo, $numero);
        }

        $stmt = $this->db->prepare(
            "SELECT id_cliente, nombre, tipo_identificacion, numero_identificacion, telefono_celular
             FROM cliente
             WHERE numero_identificacion = :num
             LIMIT 1"
        );
        $stmt->execute([':num' => trim($documentoOTipo)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Alias de búsqueda ágil por criterio (nombre o documento).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarPorCriterio(string $query): array
    {
        return $this->search($query);
    }

    /**
     * Busca clientes por coincidencia en número de documento o nombre (para autocompletado en POS).
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query): array
    {
        $clean = trim($query);
        if (empty($clean)) {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT id_cliente, nombre, tipo_identificacion, numero_identificacion, telefono_celular
             FROM cliente
             WHERE numero_identificacion LIKE :q1 OR nombre LIKE :q2
             ORDER BY nombre ASC
             LIMIT 15"
        );
        $param = '%' . $clean . '%';
        $stmt->execute([':q1' => $param, ':q2' => $param]);

        return $stmt->fetchAll();
    }

    /**
     * Registra un nuevo cliente validando unicidad de documento y campos obligatorios.
     *
     * @param array{
     *     nombre: string,
     *     tipo_identificacion: string,
     *     numero_identificacion: string,
     *     telefono_celular: string
     * } $data
     * @return int ID del cliente recién insertado
     */
    public function create(array $data): int
    {
        $tipo = strtoupper(trim((string)($data['tipo_identificacion'] ?? 'CC')));
        $numero = trim((string)($data['numero_identificacion'] ?? ''));
        $nombre = trim((string)($data['nombre'] ?? ''));
        $telefono = trim((string)($data['telefono_celular'] ?? ''));

        if (!in_array($tipo, self::TIPOS_IDENTIFICACION, true)) {
            throw new InvalidArgumentException(
                "Tipo de documento inválido [{$tipo}]. Valores permitidos: " . implode(', ', self::TIPOS_IDENTIFICACION)
            );
        }

        if (empty($numero)) {
            throw new InvalidArgumentException("El número de documento de identificación es obligatorio.");
        }

        if (empty($nombre)) {
            throw new InvalidArgumentException("El nombre del cliente es obligatorio.");
        }

        if (empty($telefono)) {
            throw new InvalidArgumentException("El número de teléfono celular es obligatorio.");
        }

        // Verificar duplicados previos
        $existente = $this->findByDocumento($tipo, $numero);
        if ($existente !== null) {
            throw new InvalidArgumentException("Ya existe un cliente registrado con el documento {$tipo} {$numero}.");
        }

        $stmt = $this->db->prepare(
            "INSERT INTO cliente (nombre, tipo_identificacion, numero_identificacion, telefono_celular)
             VALUES (:nombre, :tipo, :num, :tel)"
        );

        $stmt->execute([
            ':nombre' => $nombre,
            ':tipo'   => $tipo,
            ':num'    => $numero,
            ':tel'    => $telefono
        ]);

        return (int)$this->db->lastInsertId();
    }
}
