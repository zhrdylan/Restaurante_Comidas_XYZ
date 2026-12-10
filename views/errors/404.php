<?php
declare(strict_types=1);

use App\Utils\Icon;

http_response_code(404);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Página No Encontrada | Comidas XYZ</title>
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

        <mark class="error-badge">Página No Encontrada</mark>
        <div class="error-code">404</div>
        <h1 class="error-title">Plato o Sección Fuera de Menú</h1>
        <p class="error-desc">
            La ruta o recurso al que intentas acceder no existe, ha sido movido o no está disponible en este momento.
        </p>

        <a href="/login" class="action-button">
            <?= Icon::render('food', '', 18) ?>
            <b>Regresar al Sistema</b>
        </a>
    </main>

</body>
</html>
