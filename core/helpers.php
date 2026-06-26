<?php

declare(strict_types=1);

use App\Models\Usuario;
use Core\Session;

if (!function_exists('e')) {
    /**
     * Escapa un valor para salida HTML segura.
     */
    function e(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Devuelve el token CSRF de la sesión actual, generando uno si no existe.
     */
    function csrf_token(): string
    {
        $token = Session::get('_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf_token', $token);
        }

        return $token;
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Input oculto con el token CSRF, para usar dentro de formularios.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('old')) {
    /**
     * Recupera el input anterior flasheado para repoblar formularios.
     */
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::getFlash('_old_input', []);

        return is_array($old) ? ($old[$key] ?? $default) : $default;
    }
}

if (!function_exists('usuario_actual')) {
    /**
     * Usuario en sesión, cacheado por request. Devuelve null si no hay sesión.
     * El password queda oculto vía $hidden del modelo.
     */
    function usuario_actual(): ?Usuario
    {
        /** @var Usuario|null $usuario */
        static $usuario = null;
        static $resuelto = false;

        if ($resuelto) {
            return $usuario;
        }

        $resuelto = true;
        $id = Session::get('usuario_id');

        if ($id === null) {
            return $usuario = null;
        }

        return $usuario = Usuario::find((int) $id);
    }
}

if (!function_exists('auth_check')) {
    /** ¿Hay un usuario autenticado en sesión? */
    function auth_check(): bool
    {
        return usuario_actual() !== null;
    }
}

if (!function_exists('puede')) {
    /** Atajo: ¿el usuario actual tiene el permiso dado? */
    function puede(string $clave): bool
    {
        return usuario_actual()?->puede($clave) ?? false;
    }
}

if (!function_exists('tiene_rol')) {
    /** Atajo: ¿el usuario actual tiene el rol con ese nombre? */
    function tiene_rol(string $nombre): bool
    {
        return usuario_actual()?->tieneRol($nombre) ?? false;
    }
}
