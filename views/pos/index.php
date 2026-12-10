<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;

$usuarioSesion = $usuario ?? [];
$nombreUsuario = $usuarioSesion['nombre_completo'] ?? 'Operario POS';
$rolUsuario = $usuarioSesion['nombre_rol'] ?? 'Operario de Facturación';
$idRol = (int)($usuarioSesion['id_rol'] ?? 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($titulo ?? 'Terminal POS | Comidas XYZ') ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="<?= Csrf::getToken() ?>">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/pos.css">
</head>
<body class="pos-body" data-csrf="<?= Csrf::getToken() ?>">

    <header class="pos-navbar">
        <div class="pos-brand">
            <figure class="pos-logo-badge" style="margin: 0;">
                <img src="/logotipo.webp" alt="Comidas XYZ" class="pos-logo" onerror="this.onerror=null; this.src='/Isotipo.webp';">
            </figure>
            <mark class="pos-title-badge">Terminal POS</mark>
        </div>

        <nav class="pos-nav-actions" aria-label="Sesión de usuario">
            <figure class="pos-user-pill" style="margin: 0;">
                <b class="pos-user-avatar" aria-hidden="true">
                    <?= strtoupper(substr($nombreUsuario, 0, 1)) ?>
                </b>
                <strong class="pos-user-name"><?= Security::e($nombreUsuario) ?></strong>
            </figure>

            <form action="/logout" method="POST" style="margin: 0;">
                <?= Csrf::inputField() ?>
                <button type="submit" class="pos-btn-nav" title="Cerrar Sesión">
                    <?= Icon::render('logout', '', 16) ?>
                    <b>Salir</b>
                </button>
            </form>
        </nav>
    </header>

    <main class="pos-layout">

        <section class="pos-catalog-column">
            <header class="pos-catalog-header">
                <nav class="pos-days-bar" aria-label="Días de la semana">
                    <?php foreach ($diasSemana as $dia): ?>
                        <a href="/pos?dia=<?= urlencode($dia) ?>"
                           class="pos-day-pill <?= $dia === $diaSeleccionado ? 'active' : '' ?>">
                            <?= Security::e($dia) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="pos-search-wrapper">
                    <i class="pos-search-icon" aria-hidden="true"><?= Icon::render('search', '', 16) ?></i>
                    <input type="text" id="filtro-platos" class="pos-search-input" placeholder="Buscar plato..." autocomplete="off">
                </div>
            </header>

            <?php if ($esCatalogoGeneral): ?>
                <aside style="background: rgba(217, 119, 6, 0.1); border: 1px solid rgba(217, 119, 6, 0.3); color: #B45309; padding: 0.5rem 0.85rem; border-radius: 8px; font-size: 0.825rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <?= Icon::render('alert-warning', '', 16) ?>
                    <p style="margin: 0;">No hay menú específico programado para <strong><?= Security::e($diaSeleccionado) ?></strong>. Mostrando catálogo general de platos activos.</p>
                </aside>
            <?php endif; ?>

            <div class="pos-grid-container" id="grid-platos">
                <?php if (empty($platos)): ?>
                    <article style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--text-subtle);">
                        <h3 style="font-size: 1.1rem; font-weight: 600;">No hay platos disponibles en este momento.</h3>
                        <p style="font-size: 0.85rem;">Contacte al Administrador para configurar el menú.</p>
                    </article>
                <?php else: ?>
                    <?php foreach ($platos as $plato):
                        $precioFinal = (float)($plato['costo_despues_iva'] ?? $plato['costo_antes_iva'] ?? 0);
                        $tiempo = (int)($plato['tiempo_preparacion'] ?? 15);
                    ?>
                        <article class="pos-dish-card"
                                 data-id="<?= (int)$plato['id_producto'] ?>"
                                 data-nombre="<?= Security::e($plato['nombre']) ?>"
                                 data-precio="<?= $precioFinal ?>"
                                 data-codigo="<?= Security::e($plato['codigo_unico']) ?>">
                            <div>
                                <code class="pos-dish-code"><?= Security::e($plato['codigo_unico']) ?></code>
                                <h3 class="pos-dish-title"><?= Security::e($plato['nombre']) ?></h3>
                            </div>
                            <footer class="pos-dish-meta">
                                <time class="pos-dish-prep" datetime="PT<?= $tiempo ?>M">
                                    <?= Icon::render('clock', '', 13) ?>
                                    <b><?= $tiempo ?> min</b>
                                </time>
                                <data class="pos-dish-price" value="<?= $precioFinal ?>">$<?= number_format($precioFinal, 2, '.', ',') ?></data>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <aside class="pos-cart-column">
            <header class="pos-cart-header">
                <div class="pos-cart-title">
                    <h2 style="font-size: 1.1rem; font-weight: 700; margin: 0;">Comanda de Consumo</h2>
                    <button type="button" id="btn-limpiar-comanda" class="pos-btn-clear" title="Vaciar toda la comanda activa">
                        <?= Icon::render('trash', '', 13) ?>
                        <b>Vaciar</b>
                    </button>
                </div>

                <div class="pos-customer-box">
                    <div id="box-buscar-cliente">
                        <div class="pos-customer-search-row">
                            <div class="pos-customer-input-wrap">
                                <input type="text" id="input-buscar-cliente" class="pos-input" placeholder="Buscar cliente por cédula o nombre..." autocomplete="off" style="font-size: 0.85rem;">
                                <div id="resultados-clientes" class="pos-customer-results" style="display: none;"></div>
                            </div>
                            <button type="button" id="btn-abrir-modal-cliente" class="pos-btn pos-btn-primary" style="padding: 0 0.75rem; font-size: 0.8rem; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.3rem;" title="Registrar nuevo cliente">
                                <?= Icon::render('user-plus', '', 14) ?>
                                <b>Nuevo</b>
                            </button>
                        </div>
                    </div>

                    <div id="box-cliente-vinculado" style="display: none;">
                        <article class="pos-customer-selected-card">
                            <div class="pos-customer-selected-info">
                                <strong class="pos-customer-selected-name" id="cliente-nombre-badge">-</strong>
                                <small class="pos-customer-selected-meta" id="cliente-doc-badge">-</small>
                            </div>
                            <button type="button" id="btn-desvincular-cliente" class="pos-btn-remove-customer" title="Cambiar cliente">&times;</button>
                        </article>
                    </div>
                </div>
            </header>

            <section class="pos-cart-items-container" id="carrito-items">
                <article class="pos-cart-empty" id="carrito-vacio">
                    <figure class="pos-cart-empty-icon" style="margin: 0;"><?= Icon::render('food', '', 40) ?></figure>
                    <h3 style="font-weight: 600; font-size: 1rem; margin: 0 0 0.25rem 0;">Comanda vacía</h3>
                    <p style="font-size: 0.8rem; margin: 0;">Seleccione platos del menú para agregarlos a la orden</p>
                </article>
            </section>

            <footer class="pos-cart-footer">
                <div class="pos-breakdown-row">
                    <label>Subtotal Neto:</label>
                    <output class="pos-breakdown-value" id="display-subtotal">$ 0.00</output>
                </div>

                <div class="pos-breakdown-row">
                    <label>Impuesto al Consumo (8.00%):</label>
                    <output class="pos-breakdown-value" id="display-impoconsumo">$ 0.00</output>
                </div>

                <hr class="pos-breakdown-divider">

                <div class="pos-total-box">
                    <label class="pos-total-label">Total a Pagar:</label>
                    <output class="pos-total-amount" id="display-total">$ 0.00</output>
                </div>

                <button type="button" id="btn-liquidar-factura" class="pos-btn-checkout" disabled>
                    <?= Icon::render('zap', '', 20) ?>
                    <b>COBRAR Y FACTURAR</b>
                </button>
            </footer>
        </aside>

    </main>

    <?php require dirname(__DIR__) . '/clientes/modal_registro.php'; ?>

    <script src="/assets/js/pos.js"></script>
</body>
</html>
