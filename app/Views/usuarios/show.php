<?php
/** @var array $usuario Usuario inyectado por UsuarioController::show(). */
$this->extend('layouts.app');
$title = 'Ficha de usuario';
$active = 'usuarios';
$activo = (int) $usuario['activo'] === 1;
?>

<div class="page-head">
    <div>
        <h1><?= e($usuario['nombre']) ?></h1>
        <p class="page-head__sub">Ficha del usuario</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--ghost" href="/usuarios"><i class="ti ti-arrow-left" aria-hidden="true"></i> Volver</a>
        <?php if (puede('usuarios.editar')): ?>
            <a class="btn btn--ghost" href="/usuarios/<?= e($usuario['id']) ?>/editar"><i class="ti ti-edit" aria-hidden="true"></i> Editar</a>
            <form class="action-form" method="POST" action="/usuarios/<?= e($usuario['id']) ?>/estado">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="PATCH">
                <button class="btn btn--ghost" type="submit">
                    <i class="ti <?= $activo ? 'ti-user-off' : 'ti-user-check' ?>" aria-hidden="true"></i>
                    <?= $activo ? 'Inactivar' : 'Activar' ?>
                </button>
            </form>
        <?php endif; ?>
        <?php if (puede('usuarios.eliminar')): ?>
            <form class="action-form" method="POST" action="/usuarios/<?= e($usuario['id']) ?>"
                  data-confirm="delete" data-confirm-name="<?= e($usuario['nombre']) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="DELETE">
                <button class="btn btn--danger" type="submit"><i class="ti ti-trash" aria-hidden="true"></i> Eliminar</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--2">
    <div class="card">
        <div class="card__head">
            <h2 class="card__title">Datos de la cuenta</h2>
        </div>
        <table class="table">
            <tbody>
                <tr><td class="text-muted">ID</td><td><?= e($usuario['id']) ?></td></tr>
                <tr><td class="text-muted">Email</td><td><?= e($usuario['email']) ?></td></tr>
                <tr>
                    <td class="text-muted">Estado</td>
                    <td>
                        <?php if ((int) $usuario['activo'] === 1): ?>
                            <span class="badge badge--on">Activo</span>
                        <?php else: ?>
                            <span class="badge badge--off">Inactivo</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card__head">
            <h2 class="card__title">Actividad</h2>
        </div>
        <table class="table">
            <tbody>
                <tr><td class="text-muted">Último acceso</td><td><?= e($usuario['ultimo_acceso'] ?? 'Nunca') ?></td></tr>
                <tr><td class="text-muted">Creado</td><td><?= e($usuario['created_at'] ?? '') ?></td></tr>
                <tr><td class="text-muted">Actualizado</td><td><?= e($usuario['updated_at'] ?? '') ?></td></tr>
            </tbody>
        </table>
    </div>
</div>
