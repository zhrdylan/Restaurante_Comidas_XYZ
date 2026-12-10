<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use App\Router\Request;
use App\Router\Response;
use App\Utils\Session;

/**
 * Controlador de Autenticación y Control de Sesión (Módulos 1 y 2)
 */
class AuthController extends BaseController
{
    private Usuario $usuarioModel;

    public function __construct(?Usuario $usuarioModel = null)
    {
        $this->usuarioModel = $usuarioModel ?? new Usuario();
    }

    /**
     * Muestra la pantalla de inicio de sesión con el layout oficial.
     */
    public function mostrarLogin(Request $request): Response
    {
        Session::start();
        $usuario = Session::get('usuario');

        // Si ya cuenta con sesión activa, redirigir automáticamente según su rol
        if (!empty($usuario) && isset($usuario['id_rol'])) {
            return $this->redirigirPorRol((int)$usuario['id_rol']);
        }

        return $this->render('auth/login', [
            'titulo' => 'Iniciar Sesión | Comidas XYZ'
        ], 'auth');
    }

    /**
     * Procesa las credenciales de inicio de sesión.
     */
    public function login(Request $request): Response
    {
        $username = trim((string)$request->post('username', ''));
        $password = (string)$request->post('password', '');

        if ($username === '' || $password === '') {
            if ($request->isJson()) {
                return $this->json(['error' => 'Debe ingresar nombre de usuario y contraseña.'], 422);
            }
            Session::flash('error', 'Por favor complete todos los campos.');
            return $this->redirect('/login');
        }

        $usuario = $this->usuarioModel->authenticate($username, $password);

        if ($usuario === null) {
            if ($request->isJson()) {
                return $this->json(['error' => 'Credenciales inválidas o cuenta de usuario inactiva.'], 401);
            }
            Session::flash('error', 'Usuario o contraseña incorrectos, o cuenta inactiva.');
            return $this->redirect('/login');
        }

        // Protección contra Session Fixation
        Session::regenerate(true);
        Session::set('usuario', $usuario);

        if ($request->isJson()) {
            return $this->json([
                'success' => true,
                'usuario' => $usuario,
                'redirect' => (int)$usuario['id_rol'] === Rol::ADMIN_ID ? '/productos' : '/facturacion'
            ]);
        }

        return $this->redirigirPorRol((int)$usuario['id_rol']);
    }

    /**
     * Cierra la sesión activa del usuario.
     */
    public function logout(Request $request): Response
    {
        Session::destroy();

        if ($request->isJson()) {
            return $this->json(['success' => true, 'mensaje' => 'Sesión cerrada correctamente.']);
        }

        return $this->redirect('/login');
    }

    /**
     * Redirige al módulo correspondiente de acuerdo con el perfil RBAC.
     */
    private function redirigirPorRol(int $idRol): Response
    {
        if ($idRol === Rol::ADMIN_ID) {
            return $this->redirect('/productos');
        }

        return $this->redirect('/facturacion');
    }
}
