<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Cliente;
use App\Router\Request;
use App\Router\Response;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador para la búsqueda y registro rápido de clientes en POS
 */
class ClienteController extends BaseController
{
    private Cliente $clienteModel;

    public function __construct(?Cliente $clienteModel = null)
    {
        $this->clienteModel = $clienteModel ?? new Cliente();
    }

    /**
     * Endpoint AJAX para búsqueda predictiva por documento o nombre.
     */
    public function buscarAjax(Request $request): Response
    {
        $query = trim((string)$request->get('q', ''));

        if ($query === '') {
            return $this->json(['clientes' => []]);
        }

        $clientes = $this->clienteModel->search($query);

        return $this->json([
            'success'  => true,
            'query'    => $query,
            'clientes' => $clientes
        ]);
    }

    /**
     * Endpoint AJAX para registro modal rápido sin salir de la orden activa.
     */
    public function guardarAjax(Request $request): Response
    {
        try {
            $data = [
                'nombre'                => trim((string)$request->post('nombre', '')),
                'tipo_identificacion'   => trim((string)$request->post('tipo_identificacion', 'CC')),
                'numero_identificacion' => trim((string)$request->post('numero_identificacion', '')),
                'telefono_celular'      => trim((string)$request->post('telefono_celular', '')),
            ];

            $idCliente = $this->clienteModel->create($data);
            $clienteCreado = $this->clienteModel->findById($idCliente);

            return $this->json([
                'success'    => true,
                'mensaje'    => 'Cliente registrado exitosamente.',
                'id_cliente' => $idCliente,
                'cliente'    => $clienteCreado
            ], 201);

        } catch (InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 422);
        } catch (Throwable $e) {
            error_log("Error al registrar cliente desde POS: " . $e->getMessage());
            return $this->json([
                'success' => false,
                'error'   => 'Error interno al registrar el cliente en la base de datos.'
            ], 500);
        }
    }
}
