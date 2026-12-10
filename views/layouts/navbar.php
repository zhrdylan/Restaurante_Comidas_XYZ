<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;

$currentUri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$nombreUsuario = $usuario['nombre_completo'] ?? 'Administrador';
$rolUsuario = $usuario['nombre_rol'] ?? 'Admin Menús y Productos';
?>
<aside class="sidebar">
    <header class="sidebar-header">
        <a href="/productos" class="sidebar-brand-link" title="Inicio">
            <figure class="sidebar-logo-card">
                <img src="/logotipo.webp" alt="Comidas XYZ" class="sidebar-logo" onerror="this.onerror=null; this.src='/Isotipo.webp';">
            </figure>
        </a>
        <button type="button" id="btn-sidebar-close" class="btn-sidebar-close" aria-label="Cerrar menú" title="Cerrar navegación">
            <?= Icon::render('close', '', 18) ?>
        </button>
    </header>

    <nav class="sidebar-nav">
        <a href="/productos" class="nav-link <?= str_starts_with($currentUri, '/productos') || str_starts_with($currentUri, '/admin/productos') ? 'active' : '' ?>">
            <?= Icon::render('catalog', 'nav-icon', 20) ?>
            <b>Catálogo de Productos</b>
        </a>

        <a href="/menus" class="nav-link <?= str_starts_with($currentUri, '/menus') || str_starts_with($currentUri, '/admin/menus') ? 'active' : '' ?>">
            <?= Icon::render('calendar', 'nav-icon', 20) ?>
            <b>Menús Semanales</b>
        </a>
    </nav>

    <footer class="sidebar-footer">
        <figure class="user-card">
            <b class="user-avatar" aria-hidden="true">
                <?= strtoupper(substr($nombreUsuario, 0, 1)) ?>
            </b>
            <figcaption class="user-info">
                <strong class="user-name" title="<?= Security::e($nombreUsuario) ?>">
                    <?= Security::e($nombreUsuario) ?>
                </strong>
                <small class="user-role-badge">
                    <?= Security::e($rolUsuario) ?>
                </small>
            </figcaption>
        </figure>

        <form action="/logout" method="POST">
            <?= Csrf::inputField() ?>
            <button type="submit" class="btn-logout" title="Cerrar Sesión Activa">
                <?= Icon::render('logout', '', 16) ?>
                <b>Cerrar Sesión</b>
            </button>
        </form>
    </footer>
</aside>
