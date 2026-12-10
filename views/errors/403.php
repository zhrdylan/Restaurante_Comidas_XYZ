<?php
declare(strict_types=1);

use App\Utils\Icon;
use App\Utils\Security;

http_response_code(403);
$usuarioActivo = \App\Utils\Session::get('usuario');
$rolNombre = $usuarioActivo['nombre_rol'] ?? 'Invitado / Sin Sesión';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Acceso Denegado | Comidas XYZ</title>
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

        <mark class="error-badge">Acceso Restringido</mark>
        <div class="error-code">403</div>
        <h1 class="error-title">Acceso Denegado</h1>
        <p class="error-desc">
            No cuenta con los privilegios requeridos para acceder a esta sección del restaurante.
        </p>

        <div class="role-box">
            Su perfil activo: <strong class="role-highlight"><?= Security::e($rolNombre) ?></strong>
        </div>

        <a href="/login" class="action-button">
            <?= Icon::render('lock', '', 18) ?>
            <b>Volver al Inicio</b>
        </a>
    </main>

</body>
</html>
