/**
 * Lógica Reactiva de Productos y Cálculo en Vivo de IVA - Comidas XYZ
 * Fórmula: costo_despues_iva = costo_antes_iva * (1 + %iva / 100)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Configuración de cálculo reactivo para formulario principal
    initCalculoIva('costo_antes_iva', 'porcentaje_iva', 'costo_despues_iva');

    // 2. Configuración de cálculo reactivo para modal
    initCalculoIva('modal_costo_antes_iva', 'modal_porcentaje_iva', 'modal_costo_despues_iva');

    // 3. Validación de formularios de productos
    const formProducto = document.getElementById('form-producto');
    if (formProducto) {
        formProducto.addEventListener('submit', validarFormularioProducto);
    }

    const formModal = document.getElementById('form-modal-producto');
    if (formModal) {
        formModal.addEventListener('submit', validarFormularioProducto);
    }
});

/**
 * Enlaza los inputs de costo e IVA con el campo readonly de costo después de IVA.
 */
function initCalculoIva(idCosto, idIva, idTotal) {
    const inputCosto = document.getElementById(idCosto);
    const inputIva = document.getElementById(idIva);
    const inputTotal = document.getElementById(idTotal);

    if (!inputCosto || !inputIva || !inputTotal) {
        return;
    }

    const calcular = () => {
        const costo = parseFloat(inputCosto.value);
        const iva = parseFloat(inputIva.value);

        if (isNaN(costo) || costo <= 0) {
            inputTotal.value = '';
            return;
        }

        const porcentajeIva = isNaN(iva) || iva < 0 ? 0 : iva;
        const total = costo * (1 + (porcentajeIva / 100));

        // Formato financiero con 2 decimales
        inputTotal.value = '$ ' + total.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    inputCosto.addEventListener('input', calcular);
    inputIva.addEventListener('input', calcular);

    // Ejecutar cálculo inicial si ya existen valores (ej: pantalla de edición)
    if (inputCosto.value) {
        calcular();
    }
}

/**
 * Valida que los datos numéricos cumplan las restricciones de negocio antes del envío.
 */
function validarFormularioProducto(event) {
    const form = event.currentTarget;
    const inputCosto = form.querySelector('[name="costo_antes_iva"]');
    const inputIva = form.querySelector('[name="porcentaje_iva"]');
    const inputTiempo = form.querySelector('[name="tiempo_preparacion"]');

    const costo = parseFloat(inputCosto?.value || '0');
    const iva = parseFloat(inputIva?.value || '-1');
    const tiempo = parseInt(inputTiempo?.value || '0', 10);

    if (costo <= 0) {
        event.preventDefault();
        alert('El costo antes de IVA debe ser mayor a cero.');
        inputCosto?.focus();
        return false;
    }

    if (iva < 0) {
        event.preventDefault();
        alert('El porcentaje de IVA no puede ser negativo.');
        inputIva?.focus();
        return false;
    }

    if (tiempo <= 0) {
        event.preventDefault();
        alert('El tiempo de preparación debe ser de al menos 1 minuto.');
        inputTiempo?.focus();
        return false;
    }

    return true;
}
