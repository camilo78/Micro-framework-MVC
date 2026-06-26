<?php
/**
 * @var array $usuario   Usuario que se edita (sin password).
 * @var array $roles     Todos los roles disponibles.
 * @var array $asignados IDs de rol ya asignados al usuario.
 */
$this->extend('layouts.app');
$title = 'Editar usuario';
$active = 'usuarios';
$errors = \Core\Session::getFlash('errors', []);
?>

<div class="page-head">
    <div>
        <h1>Editar usuario</h1>
        <p class="page-head__sub">Modificar la cuenta de <?= e($usuario['nombre']) ?></p>
    </div>
    <a class="btn btn--ghost" href="/usuarios/<?= e($usuario['id']) ?>"><i class="ti ti-x" aria-hidden="true"></i> Cancelar</a>
</div>

<div class="card">
    <form method="POST" action="/usuarios/<?= e($usuario['id']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="nombre">Nombre completo</label>
                <input class="form-control" type="text" id="nombre" name="nombre" value="<?= e(old('nombre', $usuario['nombre'])) ?>">
                <?php if (isset($errors['nombre'])): ?>
                    <div class="field-error"><?= e($errors['nombre']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email', $usuario['email'])) ?>">
                <?php if (isset($errors['email'])): ?>
                    <div class="field-error"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row form-row--center">
                <label class="form-check">
                    <input type="checkbox" name="activo" value="1" <?= old('activo', (int) $usuario['activo']) ? 'checked' : '' ?>>
                    Usuario activo
                </label>
            </div>
        </div>

        <?php if (puede('usuarios.gestionar')): ?>
            <?php $actorEsSuper = usuario_actual()?->esSuperadmin() ?? false; ?>
            <hr class="card__divider">
            <label class="form-label">Roles</label>
            <div class="perm-grid">
                <?php foreach ($roles as $rol): ?>
                    <?php
                    $checked = in_array((int) $rol['id'], $asignados, true);
                    $esSuper = (int) $rol['es_superadmin'] === 1;
                    // Solo un superadmin puede otorgar/quitar el rol Superadmin.
                    $bloqueado = $esSuper && !$actorEsSuper;
                    ?>
                    <label class="perm-check">
                        <input type="checkbox" name="roles[]" value="<?= e($rol['id']) ?>"
                               <?= $checked ? 'checked' : '' ?> <?= $bloqueado ? 'disabled' : '' ?>>
                        <span><?= e($rol['nombre']) ?></span>
                        <?php if ($esSuper): ?>
                            <span class="badge badge--on">Superadmin</span>
                        <?php endif; ?>
                        <?php if ($bloqueado): ?>
                            <span class="text-muted" title="Solo un superadmin puede asignar este rol">🔒</span>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-5">
            <button type="submit" class="btn btn--primary"><i class="ti ti-device-floppy" aria-hidden="true"></i> Guardar cambios</button>
        </div>
    </form>
</div>

<div class="card mt-5" style="max-width: 560px;">
    <div class="card__head">
        <h2 class="card__title">Resetear contraseña</h2>
    </div>
    <form method="POST" action="/usuarios/<?= e($usuario['id']) ?>/password">
        <?= csrf_field() ?>

        <div class="form-row">
            <label class="form-label" for="password">Nueva contraseña</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password">
            <?php if (isset($errors['password'])): ?>
                <div class="field-error"><?= e($errors['password']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="password_confirm">Confirmar contraseña</label>
            <input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn--ghost"><i class="ti ti-key" aria-hidden="true"></i> Actualizar contraseña</button>
    </form>
</div>
