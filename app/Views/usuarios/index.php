<?php
/** @var array $usuarios Lista de usuarios inyectada por UsuarioController::index(). */
$this->extend('layouts.app');
$title = 'Usuarios';
$active = 'usuarios';
?>

<div class="page-head">
    <div>
        <h1>Usuarios</h1>
        <p class="page-head__sub">Gestión de cuentas del sistema</p>
    </div>
    <?php if (puede('usuarios.crear')): ?>
        <a class="btn btn--primary" href="/usuarios/crear"><i class="ti ti-plus" aria-hidden="true"></i> Nuevo usuario</a>
    <?php endif; ?>
</div>

<div class="card">
    <?php if ($usuarios === []): ?>
        <div class="empty-state">No hay usuarios cargados todavía.</div>
    <?php else: ?>
        <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                    <?php $activo = (int) $usuario['activo'] === 1; ?>
                    <tr>
                        <td><?= e($usuario['nombre']) ?></td>
                        <td class="text-muted"><?= e($usuario['email']) ?></td>
                        <td>
                            <?php if ($activo): ?>
                                <span class="badge badge--on">Activo</span>
                            <?php else: ?>
                                <span class="badge badge--off">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="action" href="/usuarios/<?= e($usuario['id']) ?>" title="Ver" aria-label="Ver">
                                    <i class="ti ti-eye" aria-hidden="true"></i>
                                </a>
                                <?php if (puede('usuarios.editar')): ?>
                                    <a class="action" href="/usuarios/<?= e($usuario['id']) ?>/editar" title="Editar" aria-label="Editar">
                                        <i class="ti ti-edit" aria-hidden="true"></i>
                                    </a>
                                    <form class="action-form" method="POST" action="/usuarios/<?= e($usuario['id']) ?>/estado">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_method" value="PATCH">
                                        <button class="action" type="submit"
                                                title="<?= $activo ? 'Inactivar' : 'Activar' ?>"
                                                aria-label="<?= $activo ? 'Inactivar' : 'Activar' ?>">
                                            <i class="ti <?= $activo ? 'ti-user-off' : 'ti-user-check' ?>" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if (puede('usuarios.eliminar')): ?>
                                    <form class="action-form" method="POST" action="/usuarios/<?= e($usuario['id']) ?>"
                                          data-confirm="delete" data-confirm-name="<?= e($usuario['nombre']) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button class="action action--danger" type="submit" title="Eliminar" aria-label="Eliminar">
                                            <i class="ti ti-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
