<?php
declare(strict_types=1);

use App\Utils\Icon;
use App\Utils\Security;

http_response_code(500);
$mensajeError = $mensaje ?? 'Se ha producido un error inesperado al procesar la solicitud.';
$debugMode = defined('APP_DEBUG') && APP_DEBUG === true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 Error del Servidor | Comidas XYZ</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/errors.css">
</head>
<body>

    <main class="error-card">
        <header class="brand-header">
            <img src="/logotipo.webp" alt="Comidas XYZ" class="brand-logo" onerror="this.onerror=null; this.src='/Isotipo.webp';">
        </header>

        <mark class="error-badge">Incidencia en Servidor</mark>
        <div class="error-code">500</div>
        <h1 class="error-title">Interrupción en Cocina</h1>
        <p class="error-desc">
            Ocurrió una eventualidad técnica no controlada en el servidor. El equipo técnico ha sido notificado para resolverla.
        </p>

        <?php if ($debugMode && isset($exception) && $exception instanceof \Throwable): ?>
            <div class="debug-box">
                <div class="debug-title">Detalles Técnicos (Modo Depuración Activo):</div>
                <div class="debug-trace"><?= Security::e($exception->getMessage()) ?></div>
                <div class="debug-trace" style="margin-top: 0.5rem; font-size: 0.7rem; opacity: 0.85;">
                    <?= Security::e($exception->getFile()) ?>:<?= $exception->getLine() ?>
                </div>
            </div>
        <?php endif; ?>

        <a href="/login" class="action-button">
            <?= Icon::render('settings', '', 18) ?>
            <b>Reintentar Conexión</b>
        </a>
    </main>

</body>
</html>
