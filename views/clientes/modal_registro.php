<?php
declare(strict_types=1);
?>
<aside id="modal-nuevo-cliente" class="pos-modal-backdrop" style="display: none;" aria-hidden="true" role="dialog" aria-labelledby="modal-cliente-titulo">
    <div class="pos-modal-dialog">
        <header class="pos-modal-header">
            <div>
                <h3 id="modal-cliente-titulo" class="pos-modal-title">Registrar Nuevo Cliente</h3>
                <p class="pos-modal-subtitle">Alta rápida para facturación inmediata</p>
            </div>
            <button type="button" class="pos-modal-close" id="btn-cerrar-modal-cliente" aria-label="Cerrar modal">&times;</button>
        </header>

        <form id="form-cliente-pos" novalidate>
            <div class="pos-modal-body">
                <output id="modal-cliente-alerta" class="pos-alert-error" style="display: none;"></output>

                <fieldset class="pos-form-group" style="border: none; padding: 0; margin: 0 0 1rem 0;">
                    <label for="cliente_nombre" class="pos-label">Nombre Completo <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="text" id="cliente_nombre" name="nombre" class="pos-input" placeholder="Ej. Carlos Arturo Pérez" required autocomplete="name">
                </fieldset>

                <div class="pos-form-row">
                    <fieldset class="pos-form-group" style="flex: 1; border: none; padding: 0; margin: 0;">
                        <label for="cliente_tipo_doc" class="pos-label">Tipo Documento <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                        <select id="cliente_tipo_doc" name="tipo_identificacion" class="pos-select" required>
                            <option value="CC" selected>CC - Cédula de Ciudadanía</option>
                            <option value="CE">CE - Cédula de Extranjería</option>
                            <option value="NIT">NIT - Número Identif. Tributaria</option>
                            <option value="TI">TI - Tarjeta de Identidad</option>
                            <option value="PP">PP - Pasaporte</option>
                        </select>
                    </fieldset>

                    <fieldset class="pos-form-group" style="flex: 1.5; border: none; padding: 0; margin: 0;">
                        <label for="cliente_numero_doc" class="pos-label">Número de Documento <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                        <input type="text" id="cliente_numero_doc" name="numero_identificacion" class="pos-input" placeholder="Ej. 1098765432" required autocomplete="off">
                    </fieldset>
                </div>

                <fieldset class="pos-form-group" style="border: none; padding: 0; margin: 1rem 0 0 0;">
                    <label for="cliente_telefono" class="pos-label">Teléfono Celular <abbr title="Obligatorio" style="color: var(--color-danger); text-decoration: none;">*</abbr></label>
                    <input type="tel" id="cliente_telefono" name="telefono_celular" class="pos-input" placeholder="Ej. 3159876543 (10 dígitos)" required pattern="[0-9]{10}" autocomplete="tel">
                </fieldset>
            </div>

            <footer class="pos-modal-footer">
                <button type="button" class="pos-btn pos-btn-secondary" id="btn-cancelar-modal-cliente">Cancelar</button>
                <button type="submit" class="pos-btn pos-btn-primary" id="btn-guardar-cliente-pos">
                    <b>Guardar y Vincular</b>
                </button>
            </footer>
        </form>
    </div>
</aside>
