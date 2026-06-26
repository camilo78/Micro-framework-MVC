<?php

declare(strict_types=1);

namespace Core;

/**
 * Logger de archivo simple que escribe en storage/logs/app.log.
 *
 * Formato: [YYYY-MM-DD HH:MM:SS] LEVEL: mensaje {contexto-json}
 *
 * Nunca loguear contraseñas ni atributos ocultos. Los llamadores son
 * responsables de no pasar secretos en $context; como red de seguridad
 * también se eliminan aquí las claves sensibles más comunes.
 */
final class Logger
{
    private const LOG_PATH = __DIR__ . '/../storage/logs/app.log';

    private const SENSITIVE_KEYS = ['password', 'contrasena', 'contraseña', 'pwd', 'secret', 'token'];

    public static function error(string $msg, array $context = []): void
    {
        self::write('ERROR', $msg, $context);
    }

    public static function warning(string $msg, array $context = []): void
    {
        self::write('WARNING', $msg, $context);
    }

    public static function info(string $msg, array $context = []): void
    {
        self::write('INFO', $msg, $context);
    }

    private static function write(string $level, string $msg, array $context): void
    {
        $context = self::scrub($context);

        $line = sprintf(
            '[%s] %s: %s',
            date('Y-m-d H:i:s'),
            $level,
            $msg
        );

        if ($context !== []) {
            $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $line .= ' ' . ($json ?: '{}');
        }

        $line .= PHP_EOL;

        $dir = dirname(self::LOG_PATH);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents(self::LOG_PATH, $line, FILE_APPEND | LOCK_EX);
    }

    private static function scrub(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $context[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $context[$key] = self::scrub($value);
            }
        }

        return $context;
    }
}
