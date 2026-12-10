/**
 * Lógica de Menús Semanales y Selección de Platos - Comidas XYZ
 */

document.addEventListener('DOMContentLoaded', () => {
    const checkboxes = document.querySelectorAll('.checkbox-plato');
    const contadorBadge = document.getElementById('contador-seleccionados');
    const formMenu = document.getElementById('form-menu');
    const radioDias = document.querySelectorAll('input[name="dia_semana"]');
    const inputDescripcion = document.getElementById('descripcion');

    // 1. Actualizar contador visual de platos seleccionados
    const actualizarContador = () => {
        let total = 0;
        checkboxes.forEach(cb => {
            const card = cb.closest('.dish-checkbox-item');
            if (cb.checked) {
                total++;
                if (card) card.classList.add('selected');
            } else {
                if (card) card.classList.remove('selected');
            }
        });

        if (contadorBadge) {
            contadorBadge.textContent = `${total} ${total === 1 ? 'plato seleccionado' : 'platos seleccionados'}`;
            if (total === 0) {
                contadorBadge.classList.remove('badge-info');
                contadorBadge.classList.add('badge-danger');
            } else {
                contadorBadge.classList.remove('badge-danger');
                contadorBadge.classList.add('badge-info');
            }
        }
    };

    checkboxes.forEach(cb => {
        cb.addEventListener('change', actualizarContador);
    });

    actualizarContador();

    // 2. Actualizar descripción sugerida al cambiar el día de la semana
    radioDias.forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (inputDescripcion && (!inputDescripcion.value || inputDescripcion.value.startsWith('Menú Especial del '))) {
                inputDescripcion.value = 'Menú Especial del ' + e.target.value;
            }
        });
    });

    // 3. Validación de formulario: obligatorio al menos 1 plato
    if (formMenu) {
        formMenu.addEventListener('submit', (e) => {
            const seleccionados = Array.from(checkboxes).filter(cb => cb.checked);
            if (seleccionados.length === 0) {
                e.preventDefault();
                alert('Debe seleccionar al menos un plato del catálogo para configurar el menú del día.');
                return false;
            }
            return true;
        });
    }
});
