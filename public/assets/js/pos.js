'use strict';

(function () {
    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.body?.dataset?.csrf
            || window.COMIDAS_XYZ?.csrfToken
            || '';
    };

    const config = {
        get csrfToken() {
            return getCsrfToken();
        },
        endpoints: {
            buscarCliente: '/pos/buscar-cliente',
            crearCliente:  '/pos/crear-cliente',
            liquidar:      '/pos/liquidar'
        }
    };

    // Estado reactivo del POS
    const state = {
        cliente: null,
        items: new Map() // id_producto => { id_producto, codigo_unico, nombre, valor_unitario, cantidad }
    };

    // Elementos del DOM
    const dom = {
        gridPlatos:           document.getElementById('grid-platos'),
        filtroPlatos:         document.getElementById('filtro-platos'),
        carritoItems:         document.getElementById('carrito-items'),
        carritoVacio:         document.getElementById('carrito-vacio'),
        btnLimpiarComanda:    document.getElementById('btn-limpiar-comanda'),
        displaySubtotal:      document.getElementById('display-subtotal'),
        displayImpoconsumo:   document.getElementById('display-impoconsumo'),
        displayTotal:         document.getElementById('display-total'),
        btnLiquidarFactura:   document.getElementById('btn-liquidar-factura'),

        // Búsqueda de cliente
        inputBuscarCliente:   document.getElementById('input-buscar-cliente'),
        resultadosClientes:   document.getElementById('resultados-clientes'),
        boxBuscarCliente:     document.getElementById('box-buscar-cliente'),
        boxClienteVinculado:  document.getElementById('box-cliente-vinculado'),
        clienteNombreBadge:   document.getElementById('cliente-nombre-badge'),
        clienteDocBadge:      document.getElementById('cliente-doc-badge'),
        btnDesvincularCliente:document.getElementById('btn-desvincular-cliente'),

        // Modal de cliente
        modalNuevoCliente:    document.getElementById('modal-nuevo-cliente'),
        btnAbrirModalCliente: document.getElementById('btn-abrir-modal-cliente'),
        btnCerrarModalCliente:document.getElementById('btn-cerrar-modal-cliente'),
        btnCancelarModal:     document.getElementById('btn-cancelar-modal-cliente'),
        formClientePos:       document.getElementById('form-cliente-pos'),
        modalClienteAlerta:   document.getElementById('modal-cliente-alerta'),
        btnGuardarClientePos: document.getElementById('btn-guardar-cliente-pos')
    };

    // Formateador numérico estándar para moneda colombiana
    const formatoMoneda = new Intl.NumberFormat('es-CO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    /**
     * Inicialización de eventos y listeners
     */
    function init() {
        bindPlatosEvents();
        bindCarritoEvents();
        bindClienteEvents();
        bindModalEvents();
        actualizarInterfaz();
    }

    /**
     * Vincula los clics de las tarjetas de platos
     */
    function bindPlatosEvents() {
        if (!dom.gridPlatos) return;

        dom.gridPlatos.addEventListener('click', function (e) {
            const card = e.target.closest('.pos-dish-card');
            if (!card) return;

            const id = parseInt(card.dataset.id, 10);
            const nombre = card.dataset.nombre;
            const precio = parseFloat(card.dataset.precio);
            const codigo = card.dataset.codigo;

            agregarProducto(id, nombre, precio, codigo);
        });

        // Filtro en vivo de platos
        if (dom.filtroPlatos) {
            dom.filtroPlatos.addEventListener('input', function () {
                const query = this.value.trim().toLowerCase();
                const cards = dom.gridPlatos.querySelectorAll('.pos-dish-card');

                cards.forEach(card => {
                    const nombre = (card.dataset.nombre || '').toLowerCase();
                    const codigo = (card.dataset.codigo || '').toLowerCase();
                    const match = nombre.includes(query) || codigo.includes(query);
                    card.style.display = match ? 'flex' : 'none';
                });
            });
        }
    }

    /**
     * Agrega o incrementa un producto en la comanda
     */
    function agregarProducto(id, nombre, precio, codigo) {
        if (state.items.has(id)) {
            const item = state.items.get(id);
            item.cantidad += 1;
        } else {
            state.items.set(id, {
                id_producto: id,
                codigo_unico: codigo,
                nombre: nombre,
                valor_unitario: precio,
                cantidad: 1
            });
        }
        actualizarInterfaz();
    }

    /**
     * Cambia la cantidad de un ítem (+1 / -1)
     */
    function cambiarCantidad(id, delta) {
        if (!state.items.has(id)) return;

        const item = state.items.get(id);
        item.cantidad += delta;

        if (item.cantidad <= 0) {
            state.items.delete(id);
        }
        actualizarInterfaz();
    }

    /**
     * Elimina completamente un producto de la comanda
     */
    function eliminarProducto(id) {
        if (state.items.has(id)) {
            state.items.delete(id);
            actualizarInterfaz();
        }
    }

    /**
     * Limpia la comanda por completo
     */
    function limpiarComanda() {
        if (state.items.size === 0) return;
        if (confirm('¿Desea vaciar todos los productos de la comanda actual?')) {
            state.items.clear();
            actualizarInterfaz();
        }
    }

    /**
     * Vincula eventos del carrito y liquidación
     */
    function bindCarritoEvents() {
        if (dom.btnLimpiarComanda) {
            dom.btnLimpiarComanda.addEventListener('click', limpiarComanda);
        }

        if (dom.carritoItems) {
            dom.carritoItems.addEventListener('click', function (e) {
                const btnPlus = e.target.closest('.pos-btn-qty-plus');
                if (btnPlus) {
                    const id = parseInt(btnPlus.dataset.id, 10);
                    cambiarCantidad(id, 1);
                    return;
                }

                const btnMinus = e.target.closest('.pos-btn-qty-minus');
                if (btnMinus) {
                    const id = parseInt(btnMinus.dataset.id, 10);
                    cambiarCantidad(id, -1);
                    return;
                }

                const btnDel = e.target.closest('.pos-btn-del-item');
                if (btnDel) {
                    const id = parseInt(btnDel.dataset.id, 10);
                    eliminarProducto(id);
                    return;
                }
            });
        }

        if (dom.btnLiquidarFactura) {
            dom.btnLiquidarFactura.addEventListener('click', liquidarFactura);
        }
    }

    /**
     * Realiza el recálculo financiero exacto y renderiza el DOM
     * Subtotal acumulado, Impoconsumo 8% con redondeo HALF_UP
     */
    function actualizarInterfaz() {
        let subtotal = 0;

        // Renderizar ítems
        if (state.items.size === 0) {
            if (dom.carritoVacio) dom.carritoVacio.style.display = 'block';
            if (dom.carritoItems) {
                dom.carritoItems.querySelectorAll('.pos-cart-item').forEach(el => el.remove());
            }
        } else {
            if (dom.carritoVacio) dom.carritoVacio.style.display = 'none';

            let html = '';
            state.items.forEach(item => {
                const itemTotal = Math.round(item.valor_unitario * item.cantidad * 100) / 100;
                subtotal += itemTotal;

                html += `
                    <div class="pos-cart-item" data-id="${item.id_producto}">
                        <div class="pos-item-details">
                            <div class="pos-item-name" title="${escapeHtml(item.nombre)}">${escapeHtml(item.nombre)}</div>
                            <div class="pos-item-price-unit">$${formatoMoneda.format(item.valor_unitario)} c/u</div>
                        </div>
                        <div class="pos-qty-controls">
                            <button type="button" class="pos-btn-qty pos-btn-qty-minus" data-id="${item.id_producto}" title="Restar">-</button>
                            <output class="pos-qty-display">${item.cantidad}</output>
                            <button type="button" class="pos-btn-qty pos-btn-qty-plus" data-id="${item.id_producto}" title="Sumar">+</button>
                        </div>
                        <div class="pos-item-total">$${formatoMoneda.format(itemTotal)}</div>
                        <button type="button" class="pos-btn-del-item" data-id="${item.id_producto}" title="Quitar plato">&times;</button>
                    </div>
                `;
            });

            // Reemplazar o actualizar
            const viejos = dom.carritoItems.querySelectorAll('.pos-cart-item');
            viejos.forEach(el => el.remove());
            dom.carritoItems.insertAdjacentHTML('beforeend', html);
        }

        // Subtotal con 2 decimales
        subtotal = Math.round(subtotal * 100) / 100;

        // Impoconsumo 8.00% exacto con redondeo HALF_UP
        const impoconsumo = Math.round(subtotal * 0.08 * 100) / 100;

        // Total a Pagar
        const total = Math.round((subtotal + impoconsumo) * 100) / 100;

        // Actualizar valores en pantalla
        if (dom.displaySubtotal)    dom.displaySubtotal.textContent = `$${formatoMoneda.format(subtotal)}`;
        if (dom.displayImpoconsumo) dom.displayImpoconsumo.textContent = `$${formatoMoneda.format(impoconsumo)}`;
        if (dom.displayTotal)       dom.displayTotal.textContent = `$${formatoMoneda.format(total)}`;

        // Habilitar o deshabilitar botón de liquidación
        // Requiere tener cliente vinculado y al menos 1 producto
        const puedeLiquidar = (state.cliente !== null) && (state.items.size > 0);
        if (dom.btnLiquidarFactura) {
            dom.btnLiquidarFactura.disabled = !puedeLiquidar;
        }
    }

    /**
     * Vincula búsqueda y autocompletado predictivo de clientes
     */
    function bindClienteEvents() {
        let timer = null;

        if (dom.inputBuscarCliente) {
            dom.inputBuscarCliente.addEventListener('input', function () {
                const query = this.value.trim();
                clearTimeout(timer);

                if (query.length < 2) {
                    cerrarResultadosClientes();
                    return;
                }

                timer = setTimeout(() => buscarClientes(query), 250);
            });

            // Cerrar dropdown al hacer clic fuera
            document.addEventListener('click', function (e) {
                if (!dom.boxBuscarCliente.contains(e.target)) {
                    cerrarResultadosClientes();
                }
            });
        }

        if (dom.btnDesvincularCliente) {
            dom.btnDesvincularCliente.addEventListener('click', desvincularCliente);
        }
    }

    /**
     * Consulta AJAX de clientes
     */
    async function buscarClientes(query) {
        try {
            const url = `${config.endpoints.buscarCliente}?q=${encodeURIComponent(query)}`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) throw new Error('Error al buscar clientes');
            const data = await res.json();

            mostrarResultadosClientes(data.clientes || []);
        } catch (err) {
            console.error('Error en búsqueda de clientes:', err);
        }
    }

    /**
     * Renderiza el menú desplegable con coincidencias de clientes
     */
    function mostrarResultadosClientes(clientes) {
        if (!dom.resultadosClientes) return;

        if (clientes.length === 0) {
            dom.resultadosClientes.innerHTML = `
                <div class="pos-customer-item" style="color: var(--text-subtle); cursor: default;">
                    No se encontraron clientes registrados.
                </div>
            `;
            dom.resultadosClientes.style.display = 'block';
            return;
        }

        let html = '';
        clientes.forEach(c => {
            html += `
                <div class="pos-customer-item" data-cliente='${JSON.stringify(c)}'>
                    <strong>${escapeHtml(c.nombre)}</strong>
                    <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">
                        ${escapeHtml(c.tipo_identificacion)} ${escapeHtml(c.numero_identificacion)} — Cel: ${escapeHtml(c.telefono_celular || 'N/A')}
                    </div>
                </div>
            `;
        });

        dom.resultadosClientes.innerHTML = html;
        dom.resultadosClientes.style.display = 'block';

        // Escuchar selección
        dom.resultadosClientes.querySelectorAll('.pos-customer-item').forEach(item => {
            item.addEventListener('click', function () {
                if (this.dataset.cliente) {
                    const c = JSON.parse(this.dataset.cliente);
                    seleccionarCliente(c);
                }
            });
        });
    }

    function cerrarResultadosClientes() {
        if (dom.resultadosClientes) {
            dom.resultadosClientes.style.display = 'none';
            dom.resultadosClientes.innerHTML = '';
        }
    }

    /**
     * Asigna el cliente a la comanda activa
     */
    function seleccionarCliente(c) {
        state.cliente = c;
        cerrarResultadosClientes();

        if (dom.inputBuscarCliente) dom.inputBuscarCliente.value = '';
        if (dom.boxBuscarCliente)   dom.boxBuscarCliente.style.display = 'none';

        if (dom.clienteNombreBadge) dom.clienteNombreBadge.textContent = c.nombre;
        if (dom.clienteDocBadge)    dom.clienteDocBadge.textContent = `${c.tipo_identificacion} ${c.numero_identificacion} | Tel: ${c.telefono_celular || 'N/A'}`;
        if (dom.boxClienteVinculado)dom.boxClienteVinculado.style.display = 'block';

        actualizarInterfaz();
    }

    /**
     * Remueve el cliente asignado
     */
    function desvincularCliente() {
        state.cliente = null;
        if (dom.boxClienteVinculado)dom.boxClienteVinculado.style.display = 'none';
        if (dom.boxBuscarCliente)   dom.boxBuscarCliente.style.display = 'block';
        if (dom.inputBuscarCliente) dom.inputBuscarCliente.focus();

        actualizarInterfaz();
    }

    /**
     * Gestión del modal de registro rápido de clientes
     */
    function bindModalEvents() {
        if (dom.btnAbrirModalCliente) {
            dom.btnAbrirModalCliente.addEventListener('click', abrirModalCliente);
        }

        if (dom.btnCerrarModalCliente) {
            dom.btnCerrarModalCliente.addEventListener('click', cerrarModalCliente);
        }

        if (dom.btnCancelarModal) {
            dom.btnCancelarModal.addEventListener('click', cerrarModalCliente);
        }

        // Cerrar al hacer clic en el backdrop
        if (dom.modalNuevoCliente) {
            dom.modalNuevoCliente.addEventListener('click', function (e) {
                if (e.target === dom.modalNuevoCliente) {
                    cerrarModalCliente();
                }
            });
        }

        // Envío AJAX del formulario del modal
        if (dom.formClientePos) {
            dom.formClientePos.addEventListener('submit', guardarNuevoCliente);
        }
    }

    function abrirModalCliente() {
        if (!dom.modalNuevoCliente) return;
        ocultarAlertaModal();
        if (dom.formClientePos) dom.formClientePos.reset();
        dom.modalNuevoCliente.style.display = 'flex';
        dom.modalNuevoCliente.setAttribute('aria-hidden', 'false');

        const inputNombre = document.getElementById('cliente_nombre');
        if (inputNombre) inputNombre.focus();
    }

    function cerrarModalCliente() {
        if (!dom.modalNuevoCliente) return;
        dom.modalNuevoCliente.style.display = 'none';
        dom.modalNuevoCliente.setAttribute('aria-hidden', 'true');
        ocultarAlertaModal();
    }

    function mostrarAlertaModal(msg) {
        if (dom.modalClienteAlerta) {
            dom.modalClienteAlerta.textContent = msg;
            dom.modalClienteAlerta.style.display = 'block';
        }
    }

    function ocultarAlertaModal() {
        if (dom.modalClienteAlerta) {
            dom.modalClienteAlerta.textContent = '';
            dom.modalClienteAlerta.style.display = 'none';
        }
    }

    /**
     * Guarda el cliente vía AJAX sin reiniciar la comanda activa
     */
    async function guardarNuevoCliente(e) {
        e.preventDefault();
        ocultarAlertaModal();

        const nombre = (document.getElementById('cliente_nombre')?.value || '').trim();
        const tipoDoc = document.getElementById('cliente_tipo_doc')?.value || 'CC';
        const numDoc = (document.getElementById('cliente_numero_doc')?.value || '').trim();
        const tel = (document.getElementById('cliente_telefono')?.value || '').trim();

        if (!nombre || !numDoc || !tel) {
            mostrarAlertaModal('Por favor diligencie todos los campos requeridos.');
            return;
        }

        if (dom.btnGuardarClientePos) {
            dom.btnGuardarClientePos.disabled = true;
            dom.btnGuardarClientePos.textContent = 'Guardando...';
        }

        try {
            const formData = new URLSearchParams();
            formData.append('csrf_token', config.csrfToken);
            formData.append('nombre', nombre);
            formData.append('tipo_identificacion', tipoDoc);
            formData.append('numero_identificacion', numDoc);
            formData.append('telefono_celular', tel);

            const res = await fetch(config.endpoints.crearCliente, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': config.csrfToken,
                    'Accept': 'application/json'
                },
                body: formData.toString()
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error(data.error || 'No fue posible registrar el cliente.');
            }

            // Seleccionar inmediatamente el cliente creado
            seleccionarCliente(data.cliente || {
                id_cliente: data.id_cliente,
                nombre: nombre,
                tipo_identificacion: tipoDoc,
                numero_identificacion: numDoc,
                telefono_celular: tel
            });

            cerrarModalCliente();

        } catch (err) {
            mostrarAlertaModal(err.message);
        } finally {
            if (dom.btnGuardarClientePos) {
                dom.btnGuardarClientePos.disabled = false;
                dom.btnGuardarClientePos.textContent = 'Guardar y Vincular';
            }
        }
    }

    /**
     * Emite y liquida la comanda mediante transacción atómica
     */
    async function liquidarFactura() {
        if (!state.cliente) {
            alert('Debe vincular un cliente antes de emitir la factura.');
            return;
        }

        if (state.items.size === 0) {
            alert('La comanda está vacía. Seleccione platos del menú.');
            return;
        }

        const itemsPayload = [];
        state.items.forEach(item => {
            itemsPayload.push({
                id_producto: item.id_producto,
                cantidad: item.cantidad,
                valor_unitario: item.valor_unitario
            });
        });

        if (dom.btnLiquidarFactura) {
            dom.btnLiquidarFactura.disabled = true;
            dom.btnLiquidarFactura.innerHTML = '<svg style="width:20px;height:20px;animation:spin 1s linear infinite;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10"></path></svg><b>LIQUIDANDO...</b>';
        }

        try {
            const payload = {
                csrf_token: config.csrfToken,
                id_cliente: state.cliente.id_cliente,
                items: itemsPayload
            };

            const formData = new URLSearchParams();
            formData.append('csrf_token', config.csrfToken);
            formData.append('id_cliente', state.cliente.id_cliente);
            formData.append('items', JSON.stringify(itemsPayload));

            const res = await fetch(config.endpoints.liquidar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': config.csrfToken,
                    'Accept': 'application/json'
                },
                body: formData.toString()
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error(data.error || 'Ocurrió un error al procesar la liquidación.');
            }

            // Redireccionar al comprobante fiscal / tiquete con UUID
            window.location.href = data.url_ticket || `/pos/factura/${data.uuid_factura}`;

        } catch (err) {
            alert('Error en la liquidación: ' + err.message);
            if (dom.btnLiquidarFactura) {
                dom.btnLiquidarFactura.disabled = false;
                dom.btnLiquidarFactura.innerHTML = '<svg style="width:20px;height:20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg><b>COBRAR Y FACTURAR</b>';
            }
        }
    }

    /**
     * Utilidad de escape contra XSS
     */
    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Arrancar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
