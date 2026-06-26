<?php
/**
 * @var array $rol       Rol que se edita.
 * @var array $permisos  Todos los permisos disponibles.
 * @var array $asignados Claves de permiso ya asignadas al rol.
 */
$this->extend('layouts.app');
$title = 'Editar rol';
$active = 'roles';
$errors = \Core\Session::getFlash('errors', []);
?>

<div class="page-head">
    <div>
        <h1>Editar rol</h1>
        <p class="page-head__sub">Modificar <?= e($rol['nombre']) ?> y sus permisos</p>
    </div>
    <a class="btn btn--ghost" href="/roles"><i class="ti ti-x" aria-hidden="true"></i> Cancelar</a>
</div>

<div class="card">
    <form method="POST" action="/roles/<?= e($rol['id']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="nombre">Nombre del rol</label>
                <input class="form-control" type="text" id="nombre" name="nombre" value="<?= e(old('nombre', $rol['nombre'])) ?>">
                <?php if (isset($errors['nombre'])): ?>
                    <div class="field-error"><?= e($errors['nombre']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label" for="descripcion">Descripción</label>
                <input class="form-control" type="text" id="descripcion" name="descripcion" value="<?= e(old('descripcion', $rol['descripcion'] ?? '')) ?>">
            </div>
        </div>

        <hr class="card__divider">

        <label class="form-label">Permisos</label>
        <div class="perm-grid">
            <?php foreach ($permisos as $permiso): ?>
                <?php $checked = in_array($permiso['clave'], $asignados, true); ?>
                <label class="perm-check">
                    <input type="checkbox" name="permisos[]" value="<?= e($permiso['id']) ?>" <?= $checked ? 'checked' : '' ?>>
                    <code><?= e($permiso['clave']) ?></code>
                    <span class="text-muted"><?= e($permiso['descripcion'] ?? '') ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="mt-5">
            <button type="submit" class="btn btn--primary"><i class="ti ti-device-floppy" aria-hidden="true"></i> Guardar cambios</button>
        </div>
    </form>
</div>
