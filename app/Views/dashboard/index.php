<?php
$this->extend('layouts.app');
$title = 'Dashboard';
$active = 'dashboard';

/** Iniciales para el avatar de cada usuario. */
$iniciales = static function (string $nombre): string {
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $a = mb_substr($partes[0] ?? '', 0, 1);
    $b = mb_substr($partes[1] ?? '', 0, 1);
    return mb_strtoupper($a . $b);
};
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-head__sub">Resumen del módulo de usuarios</p>
    </div>
    <a class="btn btn--primary" href="/usuarios/crear"><i class="ti ti-plus" aria-hidden="true"></i> Nuevo usuario</a>
</div>

<!-- Stats -->
<div class="grid grid--stats">
    <div class="card">
        <div class="stat__icon tint-primary">
            <i class="ti ti-users" aria-hidden="true"></i>
        </div>
        <div class="stat__label">Total de usuarios</div>
        <div class="metric"><?= e($total) ?></div>
    </div>

    <div class="card">
        <div class="stat__icon tint-success">
            <i class="ti ti-circle-check" aria-hidden="true"></i>
        </div>
        <div class="stat__label">Activos</div>
        <div class="metric"><?= e($activos) ?></div>
    </div>

    <div class="card">
        <div class="stat__icon tint-danger">
            <i class="ti ti-circle-x" aria-hidden="true"></i>
        </div>
        <div class="stat__label">Inactivos</div>
        <div class="metric"><?= e($inactivos) ?></div>
    </div>

    <div class="card">
        <div class="stat__icon tint-cyan">
            <i class="ti ti-chart-bar" aria-hidden="true"></i>
        </div>
        <div class="stat__label">% activos</div>
        <div class="metric"><?= e($pctActivos) ?>%</div>
    </div>
</div>

<!-- Recientes + distribución -->
<div class="grid grid--main mt-5">
    <div class="card">
        <div class="card__head">
            <div>
                <h2 class="card__title">Usuarios recientes</h2>
                <p class="card__sub">Últimos registros del sistema</p>
            </div>
            <a class="btn btn--ghost btn--sm" href="/usuarios">Ver todos <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
        </div>

        <?php if ($recientes === []): ?>
            <div class="empty-state">No hay usuarios cargados todavía.</div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($recientes as $u): ?>
                    <a class="item" href="/usuarios/<?= e($u['id']) ?>">
                        <div class="item__avatar"><?= e($iniciales((string) $u['nombre'])) ?></div>
                        <div class="item__body">
                            <div class="item__title"><?= e($u['nombre']) ?></div>
                            <div class="item__meta"><?= e($u['email']) ?></div>
                        </div>
                        <?php if ((int) $u['activo'] === 1): ?>
                            <span class="badge badge--on">Activo</span>
                        <?php else: ?>
                            <span class="badge badge--off">Inactivo</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card__head">
            <h2 class="card__title">Distribución</h2>
        </div>
        <div class="donut-wrap">
            <div class="donut" style="--pct: <?= e($pctActivos) ?>">
                <div class="donut__hole">
                    <div>
                        <div class="donut__value"><?= e($pctActivos) ?>%</div>
                        <div class="donut__caption">activos</div>
                    </div>
                </div>
            </div>
            <div class="legend">
                <div class="legend__item">
                    <span class="legend__dot legend__dot--on"></span>
                    Activos · <?= e($activos) ?>
                </div>
                <div class="legend__item">
                    <span class="legend__dot legend__dot--off"></span>
                    Inactivos · <?= e($inactivos) ?>
                </div>
            </div>
        </div>
    </div>
</div>
