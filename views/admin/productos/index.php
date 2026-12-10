<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;
?>
<section class="card">
    <header class="card-header">
        <div>
            <h2 class="card-title">Catálogo Gastronómico</h2>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0.25rem 0 0 0;">
                Administración de platos, costos, cálculo de IVA y tiempos de preparación
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('modal-crear-producto').style.display='flex'">
                <?= Icon::render('plus', '', 16) ?>
                <b>Registrar en Modal</b>
            </button>
            <a href="/productos/crear" class="btn btn-secondary">
                <?= Icon::render('edit', '', 16) ?>
                <b>Formulario Completo</b>
            </a>
        </div>
    </header>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th style="text-align: right;">Costo Antes IVA</th>
                    <th style="text-align: center;">% IVA</th>
                    <th style="text-align: right;">Costo Después IVA</th>
                    <th style="text-align: center;">Tiempo</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                            <p style="margin: 0;">No hay platos registrados en el catálogo.</p>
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
                                <small style="font-size: 0.78rem; color: var(--text-subtle);">
                                    <?= Security::e(mb_strimwidth((string)$p['descripcion'], 0, 45, '...')) ?>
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
                                <time datetime="PT<?= (int)$p['tiempo_preparacion'] ?>M"><?= (int)$p['tiempo_preparacion'] ?> min</time>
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
                                    <form action="/productos/inhabilitar/<?= (int)$p['id_producto'] ?>" method="POST" onsubmit="return confirm('¿Desea cambiar el estado de este plato?');">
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
</section>

<aside id="modal-crear-producto" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(8, 28, 22, 0.6); align-items: center; justify-content: center; z-index: 1000; padding: 1.5rem;" aria-modal="true" role="dialog">
    <article class="card" style="width: 100%; max-width: 650px; max-height: 90vh; overflow-y: auto; margin: 0;">
        <header class="card-header" style="margin-bottom: 1rem;">
            <h3 class="card-title">Registrar Producto en Catálogo</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('modal-crear-producto').style.display='none'" aria-label="Cerrar modal">&times;</button>
        </header>

        <form action="/productos/guardar" method="POST" id="form-modal-producto">
            <?= Csrf::inputField() ?>
            <div class="form-grid-2">
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_codigo_unico" class="form-label">Código Único <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="text" id="modal_codigo_unico" name="codigo_unico" class="form-control font-mono" placeholder="Ej: PRD-001" required>
                </fieldset>
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_nombre" class="form-label">Nombre del Plato <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="text" id="modal_nombre" name="nombre" class="form-control" placeholder="Ej: Cazuela de Mariscos" required>
                </fieldset>
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_costo_antes_iva" class="form-label">Costo Antes IVA ($) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="number" step="0.01" min="0.01" id="modal_costo_antes_iva" name="costo_antes_iva" class="form-control font-mono" placeholder="0.00" required>
                </fieldset>
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_porcentaje_iva" class="form-label">% IVA <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="number" step="0.01" min="0" max="100" id="modal_porcentaje_iva" name="porcentaje_iva" class="form-control font-mono" value="19.00" required>
                </fieldset>
                <fieldset class="form-group form-group-full" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_costo_despues_iva" class="form-label">Costo Después de IVA</label>
                    <input type="text" id="modal_costo_despues_iva" class="form-control font-mono" placeholder="$ 0.00" readonly>
                </fieldset>
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_tiempo_preparacion" class="form-label">Tiempo Prep. (min) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="number" min="1" id="modal_tiempo_preparacion" name="tiempo_preparacion" class="form-control font-mono" value="20" required>
                </fieldset>
                <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_activo" class="form-label">Estado</label>
                    <select id="modal_activo" name="activo" class="form-control">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </fieldset>
                <fieldset class="form-group form-group-full" style="border: none; padding: 0; margin: 0;">
                    <label for="modal_descripcion" class="form-label">Descripción <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <textarea id="modal_descripcion" name="descripcion" class="form-control" rows="2" placeholder="Descripción breve del plato..." required></textarea>
                </fieldset>
            </div>

            <footer class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-crear-producto').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <?= Icon::render('save', '', 16) ?>
                    <b>Guardar Plato</b>
                </button>
            </footer>
        </form>
    </article>
</aside>

<script src="/assets/js/admin-productos.js"></script>
<script src="/assets/js/productos.js"></script>
