<?php
declare(strict_types=1);

use App\Utils\Icon;
use App\Utils\Security;

$numeroFactura = str_pad((string)($factura['id_factura'] ?? '0'), 6, '0', STR_PAD_LEFT);
$uuid = (string)($factura['uuid_factura'] ?? '');
$fecha = date('d/m/Y H:i:s', strtotime((string)($factura['fecha_emision'] ?? 'now')));
$clienteNombre = (string)($factura['cliente_nombre'] ?? $cliente['nombre'] ?? 'Cliente General');
$tipoDoc = (string)($factura['tipo_identificacion'] ?? $cliente['tipo_identificacion'] ?? 'CC');
$numDoc = (string)($factura['numero_identificacion'] ?? $cliente['numero_identificacion'] ?? '222222222222');
$celular = (string)($factura['telefono_celular'] ?? $cliente['telefono_celular'] ?? 'No registrado');
$cajero = (string)($factura['cajero_nombre'] ?? 'Caja Principal');
$subtotal = (float)($factura['subtotal'] ?? 0);
$porcentajeImpo = (float)($factura['porcentaje_impoconsumo'] ?? 8.00);
$valorImpo = (float)($factura['valor_impoconsumo'] ?? 0);
$total = (float)($factura['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($titulo ?? "Factura N° {$numeroFactura}") ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/ticket.css">
</head>
<body class="ticket-body">

    <nav class="ticket-actions-bar" aria-label="Acciones de impresión">
        <a href="/pos" class="ticket-btn ticket-btn-back">
            <?= Icon::render('arrow-left', '', 18) ?>
            <b>Nueva Venta</b>
        </a>
        <button type="button" onclick="window.print()" class="ticket-btn ticket-btn-print">
            <?= Icon::render('printer', '', 18) ?>
            <b>Imprimir Tiquete</b>
        </button>
    </nav>

    <article class="ticket-paper" id="ticket-imprimible">
        <header class="ticket-header">
            <h1 class="ticket-title">RESTAURANTE COMIDAS XYZ</h1>
            <p class="ticket-meta">NIT: 901.234.567-8</p>
            <p class="ticket-meta">Calle 45 # 12-34 — Bogotá D.C., Colombia</p>
            <p class="ticket-meta">Teléfono: (+57) 300 123 4567</p>
            <p class="ticket-meta">Régimen Común — Factura de Venta POS</p>
        </header>

        <hr class="ticket-divider-double">

        <aside class="ticket-uuid-box">
            <label class="ticket-uuid-label">Identificador Fiscal Único (UUID)</label>
            <code class="ticket-uuid-value"><?= Security::e($uuid) ?></code>
        </aside>

        <dl class="ticket-info-list" style="margin: 0.5rem 0;">
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Factura N°:</dt>
                <dd style="margin: 0;">POS-<?= Security::e($numeroFactura) ?></dd>
            </div>
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Fecha y Hora:</dt>
                <dd style="margin: 0;"><time datetime="<?= Security::e($fecha) ?>"><?= Security::e($fecha) ?></time></dd>
            </div>
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Atendido por:</dt>
                <dd style="margin: 0;"><?= Security::e($cajero) ?></dd>
            </div>
        </dl>

        <hr class="ticket-divider-single">

        <h2 class="ticket-section-title" style="font-size: 0.85rem; font-weight: 700; text-transform: uppercase; margin: 0 0 0.4rem 0;">Datos del Cliente</h2>
        <dl class="ticket-info-list" style="margin: 0 0 0.5rem 0;">
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Nombre:</dt>
                <dd style="margin: 0;"><?= Security::e($clienteNombre) ?></dd>
            </div>
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Documento:</dt>
                <dd style="margin: 0;"><?= Security::e($tipoDoc) ?> <?= Security::e($numDoc) ?></dd>
            </div>
            <div class="ticket-info-row">
                <dt class="ticket-info-label">Teléfono:</dt>
                <dd style="margin: 0;"><?= Security::e($celular) ?></dd>
            </div>
        </dl>

        <hr class="ticket-divider-single">

        <table class="ticket-table">
            <thead>
                <tr>
                    <th style="width: 15%;" class="text-center">Cant</th>
                    <th style="width: 45%;">Descripción</th>
                    <th style="width: 20%;" class="text-right">V.Unit</th>
                    <th style="width: 20%;" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detalles as $item):
                    $cant = (int)$item['cantidad'];
                    $vUnit = (float)$item['valor_unitario'];
                    $vTot = (float)$item['valor_total'];
                    $nombre = (string)($item['producto_nombre'] ?? $item['nombre_producto'] ?? 'Plato');
                ?>
                    <tr>
                        <td class="text-center"><?= $cant ?></td>
                        <td>
                            <strong class="ticket-item-name" style="font-weight: 600; display: block;"><?= Security::e($nombre) ?></strong>
                        </td>
                        <td class="text-right"><?= number_format($vUnit, 2, '.', ',') ?></td>
                        <td class="text-right"><?= number_format($vTot, 2, '.', ',') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <hr class="ticket-divider-single">

        <table class="ticket-totals-table">
            <tr>
                <td>Subtotal Neto:</td>
                <td class="text-right">$<?= number_format($subtotal, 2, '.', ',') ?></td>
            </tr>
            <tr>
                <td>Impoconsumo (<?= number_format($porcentajeImpo, 2) ?>%):</td>
                <td class="text-right">$<?= number_format($valorImpo, 2, '.', ',') ?></td>
            </tr>
            <tr class="total-row">
                <td>TOTAL A PAGAR:</td>
                <td class="text-right">$<?= number_format($total, 2, '.', ',') ?></td>
            </tr>
        </table>

        <footer class="ticket-footer">
            <p>Precios vigentes al momento de la expedición.</p>
            <p>Comprobante fiscal digital con identificador único.</p>
            <p style="font-weight: 700; margin-top: 0.5rem;">¡GRACIAS POR SU COMPRA!</p>
        </footer>
    </article>

</body>
</html>
