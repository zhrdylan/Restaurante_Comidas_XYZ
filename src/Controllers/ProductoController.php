<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Producto;
use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador para la Administración de Productos y Catálogo
 * Restringido exclusivamente al Administrador de Menús y Productos (Rol ID 1)
 */
class ProductoController extends BaseController
{
    private Producto $productoModel;

    public function __construct(?Producto $productoModel = null)
    {
        $this->productoModel = $productoModel ?? new Producto();
    }

    /**
     * Muestra el catálogo de productos con opciones de filtrado, búsqueda y paginación.
     */
    public function index(Request $request): Response
    {
        $pagina = max(1, (int)$request->get('page', 1));
        $busqueda = $request->get('busqueda') !== null ? (string)$request->get('busqueda') : null;
        $porPagina = 8;

        $paginacion = $this->productoModel->obtenerPaginados($pagina, $porPagina, $busqueda);

        if ($request->isJson()) {
            return $this->json([
                'productos'  => $paginacion['items'],
                'paginacion' => $paginacion,
            ]);
        }

        return $this->render('productos/index', [
            'titulo'     => 'Catálogo de Productos | Comidas XYZ',
            'productos'  => $paginacion['items'],
            'paginacion' => $paginacion,
            'busqueda'   => $busqueda ?? '',
        ], 'main');
    }

    /**
     * Muestra el formulario para registrar un nuevo plato o bebida.
     */
    public function crear(Request $request): Response
    {
        return $this->render('productos/form', [
            'titulo'   => 'Registrar Nuevo Producto | Comidas XYZ',
            'producto' => null,
            'accion'   => '/productos/guardar',
            'esEdicion'=> false
        ], 'main');
    }

    /**
     * Almacena un nuevo producto en el catálogo.
     */
    public function guardar(Request $request): Response
    {
        try {
            $data = $this->extraerDatosRequest($request);

            // Validar unicidad del código único
            $existente = $this->productoModel->findByCodigo($data['codigo_unico']);
            if ($existente !== null) {
                if ($request->isJson()) {
                    return $this->json(['error' => 'El código de producto ya se encuentra registrado.'], 422);
                }
                Session::flash('error', 'El código de producto ya existe. Ingrese uno diferente.');
                return $this->redirect('/productos/crear');
            }

            $id = $this->productoModel->create($data);

            if ($request->isJson()) {
                return $this->json([
                    'success' => true,
                    'mensaje' => 'Producto registrado exitosamente.',
                    'id_producto' => $id
                ], 201);
            }

            Session::flash('success', 'Plato o bebida registrado correctamente en el catálogo.');
            return $this->redirect('/productos');

        } catch (InvalidArgumentException $e) {
            if ($request->isJson()) {
                return $this->json(['error' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
            return $this->redirect('/productos/crear');
        } catch (Throwable $e) {
            error_log("Error al guardar producto: " . $e->getMessage());
            if ($request->isJson()) {
                return $this->json(['error' => 'Error al guardar el producto en la base de datos.'], 500);
            }
            Session::flash('error', 'Ocurrió un error inesperado al registrar el producto.');
            return $this->redirect('/productos/crear');
        }
    }

    /**
     * Muestra el formulario de edición para un producto existente.
     */
    public function editar(Request $request, string $id): Response
    {
        $producto = $this->productoModel->findById((int)$id);

        if (!$producto) {
            if ($request->isJson()) {
                return $this->json(['error' => 'Producto no encontrado.'], 404);
            }
            Session::flash('error', 'El producto solicitado no existe.');
            return $this->redirect('/productos');
        }

        return $this->render('productos/form', [
            'titulo'   => 'Editar Producto: ' . $producto['nombre'],
            'producto' => $producto,
            'accion'   => '/productos/actualizar/' . $id,
            'esEdicion'=> true
        ], 'main');
    }

    /**
     * Actualiza la información de un producto en el catálogo.
     */
    public function actualizar(Request $request, string $id): Response
    {
        $intId = (int)$id;
        $producto = $this->productoModel->findById($intId);

        if (!$producto) {
            if ($request->isJson()) {
                return $this->json(['error' => 'Producto no encontrado.'], 404);
            }
            Session::flash('error', 'El producto a actualizar no existe.');
            return $this->redirect('/productos');
        }

        try {
            $data = $this->extraerDatosRequest($request);

            // Validar que el código no pertenezca a otro producto
            $existente = $this->productoModel->findByCodigo($data['codigo_unico']);
            if ($existente !== null && (int)$existente['id_producto'] !== $intId) {
                if ($request->isJson()) {
                    return $this->json(['error' => 'El código ya está asignado a otro producto.'], 422);
                }
                Session::flash('error', 'El código único ya pertenece a otro plato en el catálogo.');
                return $this->redirect('/productos/editar/' . $id);
            }

            $this->productoModel->update($intId, $data);

            if ($request->isJson()) {
                return $this->json([
                    'success' => true,
                    'mensaje' => 'Producto actualizado exitosamente.'
                ]);
            }

            Session::flash('success', 'Producto actualizado correctamente.');
            return $this->redirect('/productos');

        } catch (InvalidArgumentException $e) {
            if ($request->isJson()) {
                return $this->json(['error' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
            return $this->redirect('/productos/editar/' . $id);
        } catch (Throwable $e) {
            error_log("Error al actualizar producto: " . $e->getMessage());
            if ($request->isJson()) {
                return $this->json(['error' => 'Error interno al actualizar el producto.'], 500);
            }
            Session::flash('error', 'Ocurrió un error al guardar los cambios.');
            return $this->redirect('/productos/editar/' . $id);
        }
    }

    /**
     * Cambia el estado del producto (activar / inhabilitar - borrado lógico).
     */
    public function inhabilitar(Request $request, string $id): Response
    {
        $intId = (int)$id;
        $producto = $this->productoModel->findById($intId);

        if (!$producto) {
            if ($request->isJson()) {
                return $this->json(['error' => 'Producto no encontrado.'], 404);
            }
            Session::flash('error', 'Producto no encontrado.');
            return $this->redirect('/productos');
        }

        // Si se envía parámetro 'activo' explícito, usarlo; de lo contrario alternar el actual
        $nuevoEstado = $request->post('activo') !== null
            ? (bool)$request->post('activo')
            : !((int)$producto['activo'] === 1);

        $this->productoModel->toggleActivo($intId, $nuevoEstado);

        $mensaje = $nuevoEstado ? 'Producto habilitado exitosamente.' : 'Producto inhabilitado correctamente.';

        if ($request->isJson()) {
            return $this->json([
                'success' => true,
                'activo'  => $nuevoEstado,
                'mensaje' => $mensaje
            ]);
        }

        Session::flash('success', $mensaje);
        return $this->redirect('/productos');
    }

    /**
     * Extrae y normaliza los parámetros recibidos por la petición HTTP.
     *
     * @return array{
     *     codigo_unico: string,
     *     nombre: string,
     *     costo_antes_iva: float,
     *     porcentaje_iva: float,
     *     tiempo_preparacion: int,
     *     descripcion: string,
     *     activo?: bool
     * }
     */
    private function extraerDatosRequest(Request $request): array
    {
        $data = [];
        foreach ([
            'codigo_unico' => ['El código único', 30],
            'nombre' => ['El nombre', 120],
            'descripcion' => ['La descripción', 255],
        ] as $campo => [$etiqueta, $maximo]) {
            $valor = $request->post($campo);
            if (!is_string($valor) || trim($valor) === '' || !mb_check_encoding($valor, 'UTF-8')
                || mb_strlen(trim($valor), 'UTF-8') > $maximo) {
                throw new InvalidArgumentException("{$etiqueta} debe contener entre 1 y {$maximo} caracteres.");
            }
            $data[$campo] = trim($valor);
        }

        $costo = $request->post('costo_antes_iva');
        $iva = $request->post('porcentaje_iva');
        if (!is_numeric($costo) || !is_numeric($iva)) {
            throw new InvalidArgumentException('Ingrese un costo antes de IVA y un porcentaje de IVA válidos.');
        }

        $tiempo = $request->post('tiempo_preparacion');
        if (!is_numeric($tiempo) || floor((float)$tiempo) !== (float)$tiempo
            || (float)$tiempo < 1 || (float)$tiempo > Producto::TIEMPO_MAXIMO) {
            throw new InvalidArgumentException('Ingrese un tiempo de preparación válido en minutos enteros.');
        }

        $activo = $request->post('activo', true);
        if (!in_array($activo, [true, false, 1, 0, '1', '0'], true)) {
            throw new InvalidArgumentException('Seleccione un estado operativo válido.');
        }

        return $data + [
            'costo_antes_iva'    => (float)$costo,
            'porcentaje_iva'     => (float)$iva,
            'tiempo_preparacion' => (int)(float)$tiempo,
            'activo'             => (bool)$activo,
        ];
    }
}
