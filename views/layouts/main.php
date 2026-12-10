<?php
declare(strict_types=1);

use App\Utils\Icon;
use App\Utils\Security;

require __DIR__ . '/header.php';
?>
<div class="admin-layout" id="admin-layout">
    <aside id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></aside>
    <?php require __DIR__ . '/navbar.php'; ?>

    <main class="main-wrapper">
        <header class="main-header">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button type="button" id="btn-toggle-sidebar" class="btn-hamburger" aria-label="Alternar menú lateral" title="Alternar menú lateral">
                    <?= Icon::render('hamburger', '', 20) ?>
                </button>
                <h1 class="page-title"><?= Security::e($titulo ?? 'Administración') ?></h1>
            </div>
            <nav class="header-actions" aria-label="Fecha del sistema">
                <time datetime="<?= date('Y-m-d') ?>" class="font-mono" style="font-size: 0.85rem; color: var(--text-muted);">
                    <?= date('d/m/Y') ?>
                </time>
            </nav>
        </header>

        <section class="content-container">
            <?php if (!empty($flash['error'])): ?>
                <div class="alert alert-danger" role="alert" style="margin-bottom: 1.5rem;">
                    <?= Icon::render('alert-warning', '', 18) ?>
                    <output><?= Security::e($flash['error']) ?></output>
                </div>
            <?php endif; ?>

            <?php if (!empty($flash['success'])): ?>
                <div class="alert alert-success" role="status" style="margin-bottom: 1.5rem;">
                    <?= Icon::render('alert-success', '', 18) ?>
                    <output><?= Security::e($flash['success']) ?></output>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </section>
    </main>
</div>
<?php
require __DIR__ . '/footer.php';
