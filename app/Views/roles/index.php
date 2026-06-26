<?php
/** @var array $roles Roles inyectados por RolController::index(). */
$this->extend('layouts.app');
$title = 'Roles';
$active = 'roles';
?>

<div class="page-head">
    <div>
        <h1>Roles</h1>
        <p class="page-head__sub">Roles del sistema y sus permisos</p>
    </div>
    <?php if (puede('roles.gestionar')): ?>
        <a class="btn btn--primary" href="/roles/crear"><i class="ti ti-plus" aria-hidden="true"></i> Nuevo rol</a>
    <?php endif; ?>
</div>

<div class="card">
    <?php if ($roles === []): ?>
        <div class="empty-state">No hay roles cargados todavía.</div>
    <?php else: ?>
        <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Tipo</th>
                    <?php if (puede('roles.gestionar')): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $rol): ?>
                    <?php $esSuper = (int) $rol['es_superadmin'] === 1; ?>
                    <tr>
                        <td><?= e($rol['nombre']) ?></td>
                        <td class="text-muted"><?= e($rol['descripcion'] ?? '') ?></td>
                        <td>
                            <?php if ($esSuper): ?>
                                <span class="badge badge--on">Superadmin</span>
                            <?php else: ?>
                                <span class="badge badge--off">Normal</span>
                            <?php endif; ?>
                        </td>
                        <?php if (puede('roles.gestionar')): ?>
                            <td>
                                <?php if ($esSuper): ?>
                                    <span class="text-muted" title="Los roles superadmin no se editan desde la UI">—</span>
                                <?php else: ?>
                                    <div class="actions">
                                        <a class="action" href="/roles/<?= e($rol['id']) ?>/editar" title="Editar" aria-label="Editar">
                                            <i class="ti ti-edit" aria-hidden="true"></i>
                                        </a>
                                        <form class="action-form" method="POST" action="/roles/<?= e($rol['id']) ?>"
                                              data-confirm="delete" data-confirm-name="<?= e($rol['nombre']) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button class="action action--danger" type="submit" title="Eliminar" aria-label="Eliminar">
                                                <i class="ti ti-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
