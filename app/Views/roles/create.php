<?php
/** @var array $permisos Lista de permisos para los checkboxes. */
$this->extend('layouts.app');
$title = 'Nuevo rol';
$active = 'roles';
$errors = \Core\Session::getFlash('errors', []);
?>

<div class="page-head">
    <div>
        <h1>Nuevo rol</h1>
        <p class="page-head__sub">Definí un rol y los permisos que agrupa</p>
    </div>
    <a class="btn btn--ghost" href="/roles"><i class="ti ti-x" aria-hidden="true"></i> Cancelar</a>
</div>

<div class="card">
    <form method="POST" action="/roles">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="nombre">Nombre del rol</label>
                <input class="form-control" type="text" id="nombre" name="nombre" value="<?= e(old('nombre')) ?>">
                <?php if (isset($errors['nombre'])): ?>
                    <div class="field-error"><?= e($errors['nombre']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label" for="descripcion">Descripción</label>
                <input class="form-control" type="text" id="descripcion" name="descripcion" value="<?= e(old('descripcion')) ?>">
            </div>
        </div>

        <hr class="card__divider">

        <label class="form-label">Permisos</label>
        <div class="perm-grid">
            <?php foreach ($permisos as $permiso): ?>
                <label class="perm-check">
                    <input type="checkbox" name="permisos[]" value="<?= e($permiso['id']) ?>">
                    <code><?= e($permiso['clave']) ?></code>
                    <span class="text-muted"><?= e($permiso['descripcion'] ?? '') ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="mt-5">
            <button type="submit" class="btn btn--primary"><i class="ti ti-shield-plus" aria-hidden="true"></i> Crear rol</button>
        </div>
    </form>
</div>
