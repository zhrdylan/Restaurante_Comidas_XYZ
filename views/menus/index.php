<?php
declare(strict_types=1);

use App\Utils\Icon;
use App\Utils\Security;

$menusPorDia = [];
foreach ($menus as $m) {
    $menusPorDia[$m['dia_semana']] = $m;
}
?>
<section class="card">
    <header class="card-header">
        <div>
            <h2 class="card-title">Planificación Semanal de Menús</h2>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0.25rem 0 0 0;">
                Asignación de platos del catálogo a cada día de la semana (Lunes a Domingo)
            </p>
        </div>
        <div>
            <a href="/menus/crear" class="btn btn-primary">
                <?= Icon::render('plus', '', 16) ?>
                <b>Configurar Nuevo Menú</b>
            </a>
        </div>
    </header>

    <div class="week-grid">
        <?php foreach ($diasSemana as $dia): ?>
            <?php
                $menuDia = $menusPorDia[$dia] ?? null;
                $tieneMenu = $menuDia !== null;
                $totalPlatos = $tieneMenu ? (int)$menuDia['total_platos'] : 0;
            ?>
            <article class="day-card" style="<?= $tieneMenu ? 'border-top: 4px solid var(--brand-secondary);' : 'opacity: 0.85;' ?>">
                <header class="day-header">
                    <h3 class="day-title" style="margin: 0; font-size: 1.15rem; font-weight: 700;"><?= Security::e($dia) ?></h3>
                    <?php if ($tieneMenu): ?>
                        <mark class="badge badge-success font-mono">
                            <?= $totalPlatos ?> <?= $totalPlatos === 1 ? 'plato' : 'platos' ?>
                        </mark>
                    <?php else: ?>
                        <mark class="badge badge-danger">Sin Menú</mark>
                    <?php endif; ?>
                </header>

                <div style="min-height: 80px; display: flex; flex-direction: column; justify-content: space-between;">
                    <?php if ($tieneMenu): ?>
                        <div>
                            <p style="font-weight: 600; font-size: 0.9375rem; color: var(--text-main); margin-bottom: 0.35rem;">
                                <?= Security::e($menuDia['descripcion']) ?>
                            </p>
                            <p style="font-size: 0.8125rem; color: var(--text-muted); margin: 0;">
                                Platos asignados listos para visualización y venta en POS.
                            </p>
                        </div>
                        <footer style="margin-top: 1rem; display: flex; gap: 0.5rem;">
                            <a href="/menus/editar/<?= (int)$menuDia['id_menu'] ?>" class="btn btn-secondary btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;">
                                <?= Icon::render('edit', '', 14) ?> Modificar Platos
                            </a>
                        </footer>
                    <?php else: ?>
                        <div>
                            <p style="font-size: 0.875rem; color: var(--text-muted); font-style: italic; margin: 0;">
                                No se ha programado menú para este día.
                            </p>
                        </div>
                        <footer style="margin-top: 1rem;">
                            <a href="/menus/crear?dia=<?= urlencode($dia) ?>" class="btn btn-primary btn-sm" style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;">
                                <?= Icon::render('plus', '', 14) ?> Asignar Platos
                            </a>
                        </footer>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
