<?php
declare(strict_types=1);

use App\Config\Env;
use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;

$showExamplePasswords = in_array(Env::get('APP_ENV', 'local'), ['local', 'development'], true);
?>
<main class="auth-card">
    <header class="auth-header">
        <img src="/logotipo.webp" alt="Comidas XYZ" class="auth-logo" onerror="this.onerror=null; this.src='/Isotipo.webp';">
        <h1 class="auth-title">Acceso al Sistema</h1>
        <p class="auth-subtitle">Ingrese sus credenciales de usuario asignadas</p>
    </header>

    <?php if (!empty($flash['error'])): ?>
        <p class="alert alert-danger" role="alert">
            <?= Icon::render('alert-warning', '', 18) ?>
            <output><?= Security::e($flash['error']) ?></output>
        </p>
    <?php endif; ?>

    <?php if (!empty($flash['success'])): ?>
        <p class="alert alert-success" role="status">
            <?= Icon::render('alert-success', '', 18) ?>
            <output><?= Security::e($flash['success']) ?></output>
        </p>
    <?php endif; ?>

    <form action="/login" method="POST" class="auth-form" novalidate>
        <?= Csrf::inputField() ?>

        <fieldset class="form-group" style="border: none; padding: 0; margin: 0 0 1.25rem 0;">
            <label for="username" class="form-label">Usuario</label>
            <input
                type="text"
                id="username"
                name="username"
                class="form-input"
                placeholder="Ej: admin u operario"
                autocomplete="username"
                required
                autofocus
            >
        </fieldset>

        <fieldset class="form-group" style="border: none; padding: 0; margin: 0 0 1.25rem 0;">
            <label for="password" class="form-label">Contraseña</label>
            <div class="password-wrapper">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input password-input"
                    placeholder="••••••••••••"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    id="btn-toggle-password"
                    class="btn-toggle-password"
                    aria-label="Mostrar contraseña"
                    title="Mostrar u ocultar contraseña"
                    tabindex="-1"
                >
                    <i class="icon-eye" aria-hidden="true"><?= Icon::render('eye', '', 20) ?></i>
                    <i class="icon-eye-off" aria-hidden="true" style="display: none;"><?= Icon::render('eye-off', '', 20) ?></i>
                </button>
            </div>
        </fieldset>

        <button type="submit" class="btn-submit">
            <b>Iniciar Sesión</b>
            <?= Icon::render('arrow-right', '', 18) ?>
        </button>
    </form>

    <section class="auth-demo-accounts" aria-label="Accesos rápidos de usuario">
        <h2 class="demo-accounts-title" style="font-size: 0.8125rem; font-weight: 700; margin: 0 0 0.85rem 0;">Elegir usuario</h2>
        <div class="demo-cards-container">
            <button
                type="button"
                class="demo-account-card"
                data-username="admin"
                <?php if ($showExamplePasswords): ?>
                data-password="admin123"
                <?php endif; ?>
                title="Autocompletar como Administrador"
            >
                <header class="demo-card-header">
                    <mark class="demo-role-badge badge-admin">Rol 1: Admin</mark>
                    <em class="demo-fill-action">Rellenar</em>
                </header>
                <p class="demo-card-user"><strong>Usuario:</strong> <code>admin</code></p>
                <?php if ($showExamplePasswords): ?>
                <p class="demo-card-pass"><strong>Clave:</strong> <code>admin123</code></p>
                <?php endif; ?>
            </button>

            <button
                type="button"
                class="demo-account-card"
                data-username="operario"
                <?php if ($showExamplePasswords): ?>
                data-password="operario123"
                <?php endif; ?>
                title="Autocompletar como Operario POS"
            >
                <header class="demo-card-header">
                    <mark class="demo-role-badge badge-operario">Rol 2: Operario</mark>
                    <em class="demo-fill-action">Rellenar</em>
                </header>
                <p class="demo-card-user"><strong>Usuario:</strong> <code>operario</code></p>
                <?php if ($showExamplePasswords): ?>
                <p class="demo-card-pass"><strong>Clave:</strong> <code>operario123</code></p>
                <?php endif; ?>
            </button>
        </div>
    </section>

    <footer class="auth-footer">
        <small>Comidas XYZ &copy; <?= date('Y') ?> &bull; Sistema Centralizado de Menús y Facturación</small>
    </footer>
</main>

<script src="/assets/js/login.js?v=2"></script>
