<?php

declare(strict_types=1);

namespace Core;

/**
 * Wrapper de sesión seguro y minimalista.
 *
 * Las cookies se configuran como httponly, samesite=Lax y secure cuando
 * APP_ENV=production. Incluye helpers flash para datos de un solo request,
 * como errores de validación e input anterior.
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::ageFlash();

            return;
        }

        $secure = strtolower((string) Env::get('APP_ENV', 'local')) === 'production';

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        self::ageFlash();
    }

    public static function get(string $k, mixed $default = null): mixed
    {
        return $_SESSION[$k] ?? $default;
    }

    public static function set(string $k, mixed $v): void
    {
        $_SESSION[$k] = $v;
    }

    public static function forget(string $k): void
    {
        unset($_SESSION[$k]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    // ---- Flash (datos de un solo request) --------------------------------

    public static function flash(string $k, mixed $v): void
    {
        $_SESSION[self::FLASH_KEY]['new'][$k] = $v;
    }

    public static function getFlash(string $k, mixed $default = null): mixed
    {
        return $_SESSION[self::FLASH_KEY]['old'][$k] ?? $default;
    }

    /**
     * Promueve los datos flash "new" del request actual a "old" (legibles
     * en este request) y descarta el bucket "old" anterior. Se llama en start().
     */
    private static function ageFlash(): void
    {
        $new = $_SESSION[self::FLASH_KEY]['new'] ?? [];
        $_SESSION[self::FLASH_KEY]['old'] = $new;
        $_SESSION[self::FLASH_KEY]['new'] = [];
    }
}
