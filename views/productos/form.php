<?php
declare(strict_types=1);

use App\Utils\Csrf;
use App\Utils\Icon;
use App\Utils\Security;

$esEdicion = !empty($producto);
$costoAntesIva = $producto['costo_antes_iva'] ?? '';
$porcentajeIva = $producto['porcentaje_iva'] ?? '19.00';
$costoDespuesIva = $producto['costo_despues_iva'] ?? '';
?>
<article class="card" style="max-width: 800px; margin: 0 auto;">
    <header class="card-header">
        <div>
            <h2 class="card-title"><?= $esEdicion ? 'Editar Producto' : 'Registrar Nuevo Producto' ?></h2>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0.25rem 0 0 0;">
                Complete los atributos mandatorios del catálogo gastronómico
            </p>
        </div>
        <div>
            <a href="/productos" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <?= Icon::render('arrow-left', '', 14) ?>
                <b>Volver al Catálogo</b>
            </a>
        </div>
    </header>

    <form action="<?= Security::e($accion) ?>" method="POST" id="form-producto">
        <?= Csrf::inputField() ?>

        <div class="form-grid-2">
            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="codigo_unico" class="form-label">Código Único (Alfanumérico) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <input
                    type="text"
                    id="codigo_unico"
                    name="codigo_unico"
                    class="form-control font-mono"
                    placeholder="Ej: PRD-001"
                    value="<?= Security::e((string)($producto['codigo_unico'] ?? '')) ?>"
                    maxlength="30"
                    required
                >
            </fieldset>

            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="nombre" class="form-label">Nombre del Plato / Bebida <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    class="form-control"
                    placeholder="Ej: Cazuela de Mariscos"
                    value="<?= Security::e((string)($producto['nombre'] ?? '')) ?>"
                    maxlength="120"
                    required
                >
            </fieldset>

            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="costo_antes_iva" class="form-label">Costo Antes de IVA ($) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <input
                    type="number"
                    step="0.01"
                    min="0.01"
                    id="costo_antes_iva"
                    name="costo_antes_iva"
                    class="form-control font-mono"
                    placeholder="0.00"
                    value="<?= Security::e((string)$costoAntesIva) ?>"
                    required
                >
            </fieldset>

            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="porcentaje_iva" class="form-label">Porcentaje de IVA (%) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    id="porcentaje_iva"
                    name="porcentaje_iva"
                    class="form-control font-mono"
                    placeholder="19.00"
                    value="<?= Security::e((string)$porcentajeIva) ?>"
                    required
                >
            </fieldset>

            <fieldset class="form-group form-group-full" style="border: none; padding: 0; margin: 0;">
                <label for="costo_despues_iva" class="form-label">
                    Costo Después de IVA
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="costo_despues_iva"
                        class="form-control font-mono"
                        placeholder="$ 0.00"
                        value="<?= !empty($costoDespuesIva) ? '$ ' . number_format((float)$costoDespuesIva, 2, '.', ',') : '' ?>"
                        readonly
                    >
                    <output style="position: absolute; right: 12px; top: 12px; font-size: 0.8rem; color: var(--brand-secondary); font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= Icon::render('lock', '', 14) ?>
                        Calculado Automáticamente
                    </output>
                </div>
            </fieldset>

            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="tiempo_preparacion" class="form-label">Tiempo de Preparación (Minutos) <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <input
                    type="number"
                    min="1"
                    id="tiempo_preparacion"
                    name="tiempo_preparacion"
                    class="form-control font-mono"
                    placeholder="25"
                    value="<?= Security::e((string)($producto['tiempo_preparacion'] ?? '15')) ?>"
                    required
                >
            </fieldset>

            <fieldset class="form-group" style="border: none; padding: 0; margin: 0;">
                <label for="activo" class="form-label">Estado Operativo</label>
                <select id="activo" name="activo" class="form-control">
                    <option value="1" <?= (!isset($producto['activo']) || (int)$producto['activo'] === 1) ? 'selected' : '' ?>>
                        Activo (Disponible en Menús)
                    </option>
                    <option value="0" <?= (isset($producto['activo']) && (int)$producto['activo'] === 0) ? 'selected' : '' ?>>
                        Inactivo (Inhabilitado)
                    </option>
                </select>
            </fieldset>

            <fieldset class="form-group form-group-full" style="border: none; padding: 0; margin: 0;">
                <label for="descripcion" class="form-label">Descripción Detallada <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                <textarea
                    id="descripcion"
                    name="descripcion"
                    class="form-control"
                    rows="3"
                    style="height: auto; padding: 0.75rem;"
                    placeholder="Ingredientes principales, sugerencias de acompañamiento..."
                    required
                ><?= Security::e((string)($producto['descripcion'] ?? '')) ?></textarea>
            </fieldset>
        </div>

        <footer class="form-actions">
            <a href="/productos" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary" id="btn-guardar-producto">
                <?= Icon::render('save', '', 16) ?>
                <b><?= $esEdicion ? 'Guardar Cambios' : 'Registrar Producto' ?></b>
            </button>
        </footer>
    </form>
</article>

<script src="/assets/js/productos.js"></script>
<script src="/assets/js/admin-productos.js"></script>
