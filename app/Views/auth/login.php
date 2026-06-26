<?php
// Vista standalone (sin sidebar/topbar). Muestra el error genérico flasheado.
$error = \Core\Session::getFlash('login_error');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — Hospital General Atlántida</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/tabler-icons/tabler-icons.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="auth-body">
    <main class="auth-card">
        <div class="auth-brand">
            <img src="/images/logo.png" alt="Logo de Hospital Atlántida" height="40">
            <div class="auth-brand__name">Hospital de Atlántida</div>
        </div>

        <h1 class="auth-title">Iniciar sesión</h1>
        <p class="auth-sub">Ingresá tus credenciales para continuar</p>

        <?php if ($error !== null): ?>
            <div class="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login">
            <?= csrf_field() ?>

            <div class="form-row">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" autocomplete="username" autofocus
                       value="<?= e(old('email')) ?>">
            </div>

            <div class="form-row">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" type="password" id="password" name="password" autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn--primary auth-submit">
                <i class="ti ti-login-2" aria-hidden="true"></i> Entrar
            </button>
        </form>
    </main>
</body>
</html>
