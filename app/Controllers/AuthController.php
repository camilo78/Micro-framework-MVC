<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Usuario;
use Core\Logger;
use Core\QueryBuilder;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;

/**
 * Autenticación consciente de roles. El login es genérico ante cualquier
 * fallo (no filtra si el email existe o no) y aplica throttle por (email, ip).
 */
final class AuthController
{
    /** Hash bcrypt constante para correr password_verify() aunque el usuario
        no exista, y así no filtrar la existencia de la cuenta por timing. */
    private const DUMMY_HASH = '$2y$12$ALV4pbFttjmdlw3IoICZau.Wo5NLH8j24DVnYxDZ0iZ7.okHQknK.';

    private const MAX_INTENTOS = 5;

    private const BLOQUEO_MINUTOS = 15;

    private const MSG_GENERICO = 'Credenciales inválidas.';

    public function showLogin(): Response
    {
        // Si ya hay sesión, no tiene sentido ver el login.
        if (auth_check()) {
            return (new Response())->redirect('/');
        }

        return (new Response())->body((new View())->render('auth.login', []));
    }

    public function login(Request $request): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $ip = $request->ip();

        // 1. Throttle: si (email, ip) está bloqueado, ni siquiera intentamos.
        if ($this->estaBloqueado($email, $ip)) {
            Session::flash('login_error', 'Demasiados intentos fallidos. Probá de nuevo en unos minutos.');

            return (new Response())->redirect('/login');
        }

        // 2. Buscar usuario y verificar SIEMPRE (hash dummy si no existe) para
        //    no filtrar la existencia de la cuenta por tiempo de respuesta.
        $usuario = $email !== '' ? Usuario::where('email', $email)->first() : null;
        $hash = $usuario['password'] ?? self::DUMMY_HASH;
        $passwordOk = password_verify($password, $hash);

        // 3. Login válido solo si: existe + password correcto + activo.
        $valido = $usuario !== null && $passwordOk && (int) $usuario['activo'] === 1;

        if (!$valido) {
            $this->registrarFallo($email, $ip);
            Logger::warning('Intento de login fallido', ['email' => $email, 'ip' => $ip]);
            Session::flash('login_error', self::MSG_GENERICO);

            return (new Response())->redirect('/login');
        }

        // 4. Éxito: regenerar sesión, marcar acceso y limpiar el throttle.
        Session::regenerate();
        Session::set('usuario_id', (int) $usuario['id']);

        Usuario::query()
            ->where('id', '=', (int) $usuario['id'])
            ->update(['ultimo_acceso' => date('Y-m-d H:i:s')]);

        $this->limpiarIntentos($email, $ip);

        return (new Response())->redirect('/');
    }

    public function logout(Request $request): Response
    {
        // Nunca por GET: el cierre de sesión es una mutación.
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        Session::forget('usuario_id');
        Session::regenerate();

        return (new Response())->redirect('/login');
    }

    // ---- Throttle -------------------------------------------------------

    private function estaBloqueado(string $email, string $ip): bool
    {
        $row = $this->intentoRow($email, $ip);

        if ($row === null || $row['bloqueado_hasta'] === null) {
            return false;
        }

        return strtotime((string) $row['bloqueado_hasta']) > time();
    }

    private function registrarFallo(string $email, string $ip): void
    {
        $row = $this->intentoRow($email, $ip);

        if ($row === null) {
            (new QueryBuilder())
                ->table('intentos_login')
                ->insert(['email' => $email, 'ip' => $ip, 'intentos' => 1]);

            return;
        }

        $intentos = (int) $row['intentos'] + 1;

        if ($intentos >= self::MAX_INTENTOS) {
            // Bloquear y reiniciar el contador.
            (new QueryBuilder())
                ->table('intentos_login')
                ->where('email', '=', $email)
                ->where('ip', '=', $ip)
                ->update([
                    'intentos'        => 0,
                    'bloqueado_hasta' => date('Y-m-d H:i:s', time() + self::BLOQUEO_MINUTOS * 60),
                ]);

            return;
        }

        (new QueryBuilder())
            ->table('intentos_login')
            ->where('email', '=', $email)
            ->where('ip', '=', $ip)
            ->update(['intentos' => $intentos]);
    }

    private function limpiarIntentos(string $email, string $ip): void
    {
        (new QueryBuilder())
            ->table('intentos_login')
            ->where('email', '=', $email)
            ->where('ip', '=', $ip)
            ->delete();
    }

    /** @return array<string, mixed>|null */
    private function intentoRow(string $email, string $ip): ?array
    {
        return (new QueryBuilder())
            ->table('intentos_login')
            ->where('email', '=', $email)
            ->where('ip', '=', $ip)
            ->first();
    }
}
