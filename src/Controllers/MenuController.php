<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Menu;
use App\Models\Producto;
use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador para la Configuración de Menús Semanales
 * Restringido al Administrador de Menús y Productos (Rol ID 1)
 */
class MenuController extends BaseController
{
    private Menu $menuModel;
    private Producto $productoModel;

    public function __construct(?Menu $menuModel = null, ?Producto $productoModel = null)
    {
        $this->menuModel = $menuModel ?? new Menu();
        $this->productoModel = $productoModel ?? new Producto();
    }

    /**
     * Muestra la grilla de menús semanales de Lunes a Domingo.
     */
    public function index(Request $request): Response
    {
        $menus = $this->menuModel->getAllSemanales();
        $productosActivos = $this->productoModel->getAll(soloActivos: true);

        if ($request->isJson()) {
            return $this->json([
                'menus'     => $menus,
                'productos' => $productosActivos
            ]);
        }

        return $this->render('menus/index', [
            'titulo'           => 'Configuración de Menús Semanales | Comidas XYZ',
            'menus'            => $menus,
            'productosActivos' => $productosActivos,
            'diasSemana'       => Menu::DIAS_SEMANA
        ], 'main');
    }

    /**
     * Muestra la pantalla o formulario para estructurar un nuevo menú por día.
     */
    public function crear(Request $request): Response
    {
        $productosActivos = $this->productoModel->getAll(soloActivos: true);

        return $this->render('menus/form', [
            'titulo'           => 'Asignar Menú Semanal | Comidas XYZ',
            'menu'             => null,
            'productosActivos' => $productosActivos,
            'platosAsignados'  => [],
            'diasSemana'       => Menu::DIAS_SEMANA,
            'accion'           => '/menus/guardar',
            'esEdicion'        => false
        ], 'main');
    }

    /**
     * Almacena el menú semanal y vincula sus platos en la tabla N:M menu_producto.
     */
    public function guardar(Request $request): Response
    {
        try {
            $descripcion = trim((string)$request->post('descripcion', ''));
            $diaSemana = trim((string)$request->post('dia_semana', ''));
            $productos = $request->post('productos', []);

            if (!is_array($productos)) {
                $productos = [];
            }

            if ($descripcion === '') {
                throw new InvalidArgumentException("La descripción del menú es obligatoria.");
            }

            if (empty($productos)) {
                throw new InvalidArgumentException("Debe seleccionar al menos un plato para configurar el menú.");
            }

            $idMenu = $this->menuModel->createWithProductos($descripcion, $diaSemana, $productos);

            if ($request->isJson()) {
                return $this->json([
                    'success' => true,
                    'mensaje' => 'Menú semanal creado y platos asignados exitosamente.',
                    'id_menu' => $idMenu
                ], 201);
            }

            Session::flash('success', "Menú para el día [{$diaSemana}] configurado correctamente.");
            return $this->redirect('/menus');

        } catch (InvalidArgumentException $e) {
            if ($request->isJson()) {
                return $this->json(['error' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
            return $this->redirect('/menus/crear');
        } catch (Throwable $e) {
            error_log("Error al guardar menú: " . $e->getMessage());
            if ($request->isJson()) {
                return $this->json(['error' => 'Error interno al registrar el menú semanal.'], 500);
            }
            Session::flash('error', 'Ocurrió un error inesperado al guardar el menú.');
            return $this->redirect('/menus/crear');
        }
    }

    /**
     * Muestra el formulario para modificar un menú existente y su lista de platos.
     */
    public function editar(Request $request, string $id): Response
    {
        $intId = (int)$id;
        $menu = $this->menuModel->findById($intId);

        if (!$menu) {
            if ($request->isJson()) {
                return $this->json(['error' => 'Menú no encontrado.'], 404);
            }
            Session::flash('error', 'El menú seleccionado no existe.');
            return $this->redirect('/menus');
        }

        $productosActivos = $this->productoModel->getAll(soloActivos: true);
        $platosAsignados = $this->menuModel->getProductosByMenu($intId);
        $asignadosIds = array_column($platosAsignados, 'id_producto');

        return $this->render('menus/form', [
            'titulo'           => 'Editar Menú del ' . $menu['dia_semana'],
            'menu'             => $menu,
            'productosActivos' => $productosActivos,
            'platosAsignados'  => $asignadosIds,
            'diasSemana'       => Menu::DIAS_SEMANA,
            'accion'           => '/menus/actualizar/' . $id,
            'esEdicion'        => true
        ], 'main');
    }

    /**
     * Actualiza el menú y su asignación de platos.
     */
    public function actualizar(Request $request, string $id): Response
    {
        $intId = (int)$id;

        try {
            $descripcion = trim((string)$request->post('descripcion', ''));
            $diaSemana = trim((string)$request->post('dia_semana', ''));
            $productos = $request->post('productos', []);

            if (!is_array($productos)) {
                $productos = [];
            }

            if ($descripcion === '') {
                throw new InvalidArgumentException("La descripción del menú es obligatoria.");
            }

            if (empty($productos)) {
                throw new InvalidArgumentException("Debe seleccionar al menos un plato para el menú.");
            }

            $this->menuModel->updateWithProductos($intId, $descripcion, $diaSemana, $productos);

            if ($request->isJson()) {
                return $this->json([
                    'success' => true,
                    'mensaje' => 'Menú actualizado exitosamente.'
                ]);
            }

            Session::flash('success', 'Menú y platos asociados actualizados correctamente.');
            return $this->redirect('/menus');

        } catch (InvalidArgumentException $e) {
            if ($request->isJson()) {
                return $this->json(['error' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
            return $this->redirect('/menus/editar/' . $id);
        } catch (Throwable $e) {
            error_log("Error al actualizar menú: " . $e->getMessage());
            if ($request->isJson()) {
                return $this->json(['error' => 'Error al actualizar el menú.'], 500);
            }
            Session::flash('error', 'Ocurrió un error al actualizar el menú.');
            return $this->redirect('/menus/editar/' . $id);
        }
    }

    /**
     * Retorna el detalle de un menú y sus platos en formato JSON.
     */
    public function detalle(Request $request, string $id): Response
    {
        $intId = (int)$id;
        $menu = $this->menuModel->findById($intId);

        if (!$menu) {
            return $this->json(['error' => 'Menú no encontrado.'], 404);
        }

        $productos = $this->menuModel->getProductosByMenu($intId);

        return $this->json([
            'menu'      => $menu,
            'productos' => $productos
        ]);
    }

    /**
     * Endpoint API para consultar los platos configurados para un día específico (utilizado por el POS).
     */
    public function porDia(Request $request, string $dia): Response
    {
        $diaDecodificado = urldecode($dia);
        $menu = $this->menuModel->getByDia($diaDecodificado, soloActivo: true);

        if (!$menu) {
            return $this->json([
                'dia'       => $diaDecodificado,
                'menu'      => null,
                'productos' => []
            ]);
        }

        $productos = $this->menuModel->getProductosByMenu((int)$menu['id_menu']);

        return $this->json([
            'dia'       => $diaDecodificado,
            'menu'      => $menu,
            'productos' => $productos
        ]);
    }
}
