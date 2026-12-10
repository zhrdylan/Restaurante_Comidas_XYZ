<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;

$esEdicion = !empty($menu);
$diaSeleccionado = $menu['dia_semana'] ?? ($_GET['dia'] ?? 'Lunes');
$descripcion = $menu['descripcion'] ?? 'Menú Especial del ' . $diaSeleccionado;
$asignadosIds = $platosAsignados ?? [];
?>
<article class="card" style="max-width: 900px; margin: 0 auto;">
    <header class="card-header">
        <div>
            <h2 class="card-title"><?= $esEdicion ? 'Modificar Menú Semanal' : 'Configurar Menú Semanal' ?></h2>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0.25rem 0 0 0;">
                Seleccione el día de la semana y marque al menos un plato del catálogo gastronómico
            </p>
        </div>
        <div>
            <a href="/menus" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <?= Icon::render('arrow-left', '', 14) ?>
                <b>Volver a Menús</b>
            </a>
        </div>
    </header>

    <form action="<?= Security::e($accion) ?>" method="POST" id="form-menu">
        <?= Csrf::inputField() ?>

        <fieldset class="form-group" style="border: none; padding: 0; margin: 0 0 1.5rem 0;">
            <legend class="form-label" style="font-weight: 600; margin-bottom: 0.5rem;">Día de la Semana Asignado <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></legend>
            <div class="segmented-control" id="segmented-dias">
                <?php foreach ($diasSemana as $dia): ?>
                    <label class="segment-item">
                        <input
                            type="radio"
                            name="dia_semana"
                            value="<?= Security::e($dia) ?>"
                            <?= $dia === $diaSeleccionado ? 'checked' : '' ?>
                            required
                        >
                        <b class="segment-label"><?= Security::e($dia) ?></b>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="form-group" style="border: none; padding: 0; margin: 0 0 1.5rem 0;">
            <label for="descripcion" class="form-label">Descripción del Menú <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
            <input
                type="text"
                id="descripcion"
                name="descripcion"
                class="form-control"
                placeholder="Ej: Menú Ejecutivo y Platos Especiales del Viernes"
                value="<?= Security::e((string)$descripcion) ?>"
                maxlength="150"
                required
            >
        </fieldset>

        <fieldset class="form-group" style="border: none; padding: 0; margin: 0 0 1.5rem 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <label class="form-label" style="margin-bottom: 0;">
                    Seleccionar Platos Disponibles (Mínimo 1 plato obligatorio) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr>
                </label>
                <output id="contador-seleccionados" class="badge badge-info font-mono">
                    0 seleccionados
                </output>
            </div>

            <?php if (empty($productosActivos)): ?>
                <p class="alert alert-danger" role="alert">
                    No hay productos activos en el catálogo. Primero registre platos en la sección de Productos.
                </p>
            <?php else: ?>
                <div class="dishes-selection-grid" id="dishes-container">
                    <?php foreach ($productosActivos as $prod): ?>
                        <?php
                            $idProd = (int)$prod['id_producto'];
                            $estaAsignado = in_array($idProd, $asignadosIds, true);
                            $tiempo = (int)($prod['tiempo_preparacion'] ?? 15);
                            $precio = (float)($prod['costo_despues_iva'] ?? 0);
                        ?>
                        <label class="dish-checkbox-item <?= $estaAsignado ? 'selected' : '' ?>">
                            <input
                                type="checkbox"
                                name="productos[]"
                                value="<?= $idProd ?>"
                                class="checkbox-plato"
                                <?= $estaAsignado ? 'checked' : '' ?>
                            >
                            <div class="dish-checkbox-body">
                                <strong class="dish-checkbox-title" title="<?= Security::e($prod['nombre']) ?>">
                                    <?= Security::e($prod['nombre']) ?>
                                </strong>
                                <code class="dish-checkbox-code">
                                    <?= Security::e($prod['codigo_unico']) ?>
                                </code>
                                <footer class="dish-checkbox-meta">
                                    <time class="dish-checkbox-prep" datetime="PT<?= $tiempo ?>M">
                                        <?= Icon::render('clock', '', 13) ?>
                                        <b><?= $tiempo ?> min</b>
                                    </time>
                                    <data class="dish-checkbox-price" value="<?= $precio ?>">$<?= number_format($precio, 2, '.', ',') ?></data>
                                </footer>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </fieldset>

        <footer class="form-actions">
            <a href="/menus" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary" id="btn-guardar-menu">
                <?= Icon::render('save', '', 16) ?>
                <b><?= $esEdicion ? 'Actualizar Menú' : 'Guardar Menú Semanal' ?></b>
            </button>
        </footer>
    </form>
</article>

<script src="/assets/js/menus.js"></script>
<script src="/assets/js/admin-menus.js"></script>
