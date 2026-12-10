<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;
?>
<section class="card">
    <header class="card-header" style="flex-wrap: wrap; gap: 1rem;">
        <div>
            <h2 class="card-title">Gestión de Catálogo</h2>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0.25rem 0 0 0;">
                Parametrización de platos, bebidas, costos e impuestos del restaurante
            </p>
        </div>
        <div class="card-header-actions">
            <form method="GET" action="/productos" class="search-form-group">
                <i class="search-icon" aria-hidden="true"><?= Icon::render('search', '', 16) ?></i>
                <input
                    type="text"
                    name="busqueda"
                    value="<?= Security::e($busqueda ?? '') ?>"
                    placeholder="Buscar plato o código..."
                    class="search-input"
                    autocomplete="off"
                >
                <?php if (!empty($busqueda)): ?>
                    <a href="/productos" class="search-clear-btn" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                        <?= Icon::render('close', '', 14) ?>
                    </a>
                <?php endif; ?>
            </form>
            <a href="/productos/crear" class="btn btn-primary">
                <?= Icon::render('plus', '', 16) ?>
                <b>Nuevo Producto</b>
            </a>
        </div>
    </header>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre del Plato / Bebida</th>
                    <th style="text-align: right;">Costo Antes IVA</th>
                    <th style="text-align: center;">% IVA</th>
                    <th style="text-align: right;">Costo Después IVA</th>
                    <th style="text-align: center;">Tiempo Prep.</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                            <?php if (!empty($busqueda)): ?>
                                <p style="margin: 0 0 0.5rem 0; font-size: 1rem;">No se encontraron productos que coincidan con "<strong><?= Security::e($busqueda) ?></strong>".</p>
                                <a href="/productos" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <?= Icon::render('close', '', 14) ?> Limpiar búsqueda
                                </a>
                            <?php else: ?>
                                <p style="margin: 0;">No hay productos registrados en el catálogo aún.</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $p): ?>
                        <tr>
                            <td>
                                <code class="font-mono" style="font-weight: 700; background: var(--bg-canvas); padding: 0.2rem 0.5rem; border-radius: 6px;">
                                    <?= Security::e($p['codigo_unico']) ?>
                                </code>
                            </td>
                            <td>
                                <strong style="font-weight: 600; color: var(--text-main); display: block;">
                                    <?= Security::e($p['nombre']) ?>
                                </strong>
                                <small style="font-size: 0.78rem; color: var(--text-subtle);" title="<?= Security::e($p['descripcion']) ?>">
                                    <?= Security::e(mb_strimwidth((string)$p['descripcion'], 0, 50, '...')) ?>
                                </small>
                            </td>
                            <td style="text-align: right;" class="font-mono">
                                <data class="price-text" value="<?= (float)$p['costo_antes_iva'] ?>">$<?= number_format((float)$p['costo_antes_iva'], 2, '.', ',') ?></data>
                            </td>
                            <td style="text-align: center;">
                                <mark class="badge badge-info font-mono">
                                    <?= number_format((float)$p['porcentaje_iva'], 2) ?>%
                                </mark>
                            </td>
                            <td style="text-align: right;" class="price-text">
                                <data class="price-text font-bold" value="<?= (float)$p['costo_despues_iva'] ?>">$<?= number_format((float)$p['costo_despues_iva'], 2, '.', ',') ?></data>
                            </td>
                            <td style="text-align: center;" class="font-mono">
                                <time datetime="PT<?= (int)$p['tiempo_preparacion'] ?>M" style="display: inline-flex; align-items: center; gap: 0.3rem;">
                                    <?= Icon::render('clock', '', 14) ?>
                                    <b><?= (int)$p['tiempo_preparacion'] ?> min</b>
                                </time>
                            </td>
                            <td style="text-align: center;">
                                <?php if ((int)$p['activo'] === 1): ?>
                                    <mark class="badge badge-success">Activo</mark>
                                <?php else: ?>
                                    <mark class="badge badge-danger">Inactivo</mark>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: inline-flex; gap: 0.4rem;">
                                    <a href="/productos/editar/<?= (int)$p['id_producto'] ?>" class="btn btn-secondary btn-sm" title="Editar">
                                        <?= Icon::render('edit', '', 14) ?> Editar
                                    </a>
                                    <form action="/productos/inhabilitar/<?= (int)$p['id_producto'] ?>" method="POST" onsubmit="return confirm('¿Está seguro de cambiar el estado de este producto?');">
                                        <?= Csrf::inputField() ?>
                                        <?php if ((int)$p['activo'] === 1): ?>
                                            <button type="submit" class="btn btn-danger-outline btn-sm" title="Inhabilitar">
                                                <?= Icon::render('ban', '', 14) ?> Inhabilitar
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-success-outline btn-sm" title="Reactivar">
                                                <?= Icon::render('check', '', 14) ?> Habilitar
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($paginacion) && $paginacion['total_paginas'] > 1): ?>
        <nav class="pagination-wrapper" aria-label="Navegación de páginas de catálogo">
            <div class="pagination-info">
                Mostrando <strong><?= $paginacion['desde'] ?></strong> a <strong><?= $paginacion['hasta'] ?></strong> de <strong><?= $paginacion['total'] ?></strong> productos
            </div>
            <div class="pagination-controls">
                <?php
                $paginaActual = (int)$paginacion['pagina_actual'];
                $totalPaginas = (int)$paginacion['total_paginas'];
                $queryParams = !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : '';
                ?>
                <a href="/productos?page=<?= max(1, $paginaActual - 1) . $queryParams ?>"
                   class="page-btn <?= $paginaActual <= 1 ? 'disabled' : '' ?>"
                   aria-label="Página anterior">
                    <?= Icon::render('chevron-left', '', 14) ?>
                    Anterior
                </a>

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                    <?php if ($i === 1 || $i === $totalPaginas || ($i >= $paginaActual - 2 && $i <= $paginaActual + 2)): ?>
                        <a href="/productos?page=<?= $i . $queryParams ?>"
                           class="page-btn <?= $i === $paginaActual ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php elseif ($i === $paginaActual - 3 || $i === $paginaActual + 3): ?>
                        <b class="page-btn disabled">&hellip;</b>
                    <?php endif; ?>
                <?php endfor; ?>

                <a href="/productos?page=<?= min($totalPaginas, $paginaActual + 1) . $queryParams ?>"
                   class="page-btn <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>"
                   aria-label="Página siguiente">
                    Siguiente
                    <?= Icon::render('chevron-right', '', 14) ?>
                </a>
            </div>
        </nav>
    <?php elseif (!empty($paginacion)): ?>
        <div class="pagination-wrapper">
            <div class="pagination-info">
                Total de productos en catálogo: <strong><?= $paginacion['total'] ?></strong>
            </div>
        </div>
    <?php endif; ?>
</section>
