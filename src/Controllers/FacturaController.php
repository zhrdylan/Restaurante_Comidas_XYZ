<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Factura;
use App\Models\Menu;
use App\Models\Producto;
use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador de Facturación POS, Liquidación con Impoconsumo 8% y Emisión de Tiquetes
 */
class FacturaController extends BaseController
{
    private Factura $facturaModel;
    private Menu $menuModel;
    private Producto $productoModel;

    public function __construct(
        ?Factura $facturaModel = null,
        ?Menu $menuModel = null,
        ?Producto $productoModel = null
    ) {
        $this->facturaModel = $facturaModel ?? new Factura();
        $this->menuModel = $menuModel ?? new Menu();
        $this->productoModel = $productoModel ?? new Producto();
    }

    /**
     * Muestra la Terminal de Punto de Venta (POS) Split-Screen táctil/desktop.
     */
    public function pos(Request $request): Response
    {
        $diasSemanaMap = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo'
        ];

        $diaActual = $diasSemanaMap[(int)date('N')] ?? 'Lunes';
        $diaSeleccionado = trim((string)$request->get('dia', $diaActual));

        if (!in_array($diaSeleccionado, Menu::DIAS_SEMANA, true)) {
            $diaSeleccionado = $diaActual;
        }

        // Cargar menú del día seleccionado
        $menuDelDia = $this->menuModel->getByDia($diaSeleccionado, soloActivo: true);
        $platos = $menuDelDia ? $this->menuModel->getProductosByMenu((int)$menuDelDia['id_menu']) : [];

        // Si no hay menú configurado para ese día, cargar catálogo de productos activos como fallback
        $esCatalogoGeneral = false;
        if (empty($platos)) {
            $platos = $this->productoModel->getAll(soloActivos: true);
            $esCatalogoGeneral = true;
        }

        return $this->render('pos/index', [
            'titulo'             => 'Terminal POS | Comidas XYZ',
            'diaSeleccionado'    => $diaSeleccionado,
            'diasSemana'         => Menu::DIAS_SEMANA,
            'menuDelDia'         => $menuDelDia,
            'platos'             => $platos,
            'esCatalogoGeneral'  => $esCatalogoGeneral,
        ], 'none');
    }

    /**
     * Procesa la liquidación y emisión transaccional de la comanda.
     */
    public function emitir(Request $request): Response
    {
        Session::start();
        $usuario = Session::get('usuario');
        $idUsuario = isset($usuario['id_usuario']) ? (int)$usuario['id_usuario'] : 0;

        if ($idUsuario <= 0) {
            return $this->json(['error' => 'Sesión no válida o expirada. Vuelva a iniciar sesión.'], 401);
        }

        $idCliente = (int)$request->post('id_cliente', 0);
        $items = $request->post('items', []);

        // Si items llegó como string JSON (en peticiones application/x-www-form-urlencoded)
        if (is_string($items)) {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [];
        }

        if ($idCliente <= 0) {
            return $this->json(['error' => 'Debe vincular un cliente receptor antes de liquidar la cuenta.'], 422);
        }

        if (empty($items) || !is_array($items)) {
            return $this->json(['error' => 'La comanda está vacía. Seleccione al menos un plato.'], 422);
        }

        try {
            $resultado = $this->facturaModel->emitirFactura($idCliente, $idUsuario, $items);

            $uuid = $resultado['uuid_factura'];

            return $this->json([
                'success'           => true,
                'mensaje'           => 'Factura emitida y liquidada exitosamente.',
                'id_factura'        => $resultado['id_factura'],
                'uuid_factura'      => $uuid,
                'subtotal'          => $resultado['subtotal'],
                'valor_impoconsumo' => $resultado['valor_impoconsumo'],
                'total_pagar'       => $resultado['total_pagar'],
                'url_ticket'        => "/pos/factura/{$uuid}"
            ], 201);

        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log("Error al liquidar factura en POS: " . $e->getMessage());
            return $this->json(['error' => 'Fallo al procesar la liquidación: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Renderiza el comprobante de venta para impresión.
     */
    public function detalle(Request $request, string $uuid): Response
    {
        $factura = $this->facturaModel->findByUuid($uuid);

        if (!$factura) {
            $errorView = dirname(__DIR__, 2) . '/views/errors/404.php';
            if (file_exists($errorView)) {
                ob_start();
                $path = $request->getPath();
                require $errorView;
                return Response::html((string)ob_get_clean(), 404);
            }
            return Response::html('<h1>Factura no encontrada</h1>', 404);
        }

        $detalles = $this->facturaModel->getDetalles((int)$factura['id_factura']);

        return $this->render('pos/ticket', [
            'titulo'   => 'Comprobante Fiscal - ' . $uuid,
            'factura'  => $factura,
            'detalles' => $detalles,
        ], 'none');
    }
}
