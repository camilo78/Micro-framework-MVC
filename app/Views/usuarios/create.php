<?php
$this->extend('layouts.app');
$title = 'Nuevo usuario';
$active = 'usuarios';
$errors = \Core\Session::getFlash('errors', []);
?>

<div class="page-head">
    <div>
        <h1>Nuevo usuario</h1>
        <p class="page-head__sub">Alta de una cuenta en el sistema</p>
    </div>
    <a class="btn btn--ghost" href="/usuarios"><i class="ti ti-x" aria-hidden="true"></i> Cancelar</a>
</div>

<div class="card">
    <form method="POST" action="/usuarios">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="nombre">Nombre completo</label>
                <input class="form-control" type="text" id="nombre" name="nombre" value="<?= e(old('nombre')) ?>">
                <?php if (isset($errors['nombre'])): ?>
                    <div class="field-error"><?= e($errors['nombre']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>">
                <?php if (isset($errors['email'])): ?>
                    <div class="field-error"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" type="password" id="password" name="password">
                <?php if (isset($errors['password'])): ?>
                    <div class="field-error"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row form-row--center">
                <label class="form-check">
                    <input type="checkbox" name="activo" value="1" <?= old('activo', 1) ? 'checked' : '' ?>>
                    Usuario activo
                </label>
            </div>

            <div class="form-row--full mt-2">
                <button type="submit" class="btn btn--primary"><i class="ti ti-user-plus" aria-hidden="true"></i> Crear usuario</button>
            </div>
        </div>
    </form>
</div>
