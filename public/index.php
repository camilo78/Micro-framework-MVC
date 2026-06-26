<?php

declare(strict_types=1);

use Core\Env;
use Core\Logger;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\Session;

/**
 * Front controller — punto de entrada único de la aplicación.
 *
 * Orden de arranque: autoload -> Env -> manejo de errores -> sesión -> router
 * -> dispatch -> send.
 */

require __DIR__ . '/../vendor/autoload.php';

// ---- Entorno ------------------------------------------------------------

Env::load(__DIR__ . '/../.env');

$isProduction = strtolower((string) Env::get('APP_ENV', 'local')) === 'production';
// El detalle de error se apaga SIEMPRE en producción, aunque APP_DEBUG quede
// en true por error: producción nunca debe filtrar stack traces al cliente.
$isDebug = strtolower((string) Env::get('APP_DEBUG', 'false')) === 'true' && !$isProduction;

// ---- Manejo de errores y excepciones ------------------------------------

error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    // Convertir errores PHP en excepciones para que un solo handler los gestione.
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e) use ($isDebug): void {
    Logger::error($e->getMessage(), [
        'exception' => $e::class,
        'file'      => $e->getFile(),
        'line'      => $e->getLine(),
    ]);

    $response = new Response();
    $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

    if ($isDebug) {
        $detail = sprintf(
            "%s: %s\nin %s:%d\n\n%s",
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );

        $response = $wantsJson
            ? $response->json(['error' => $e->getMessage(), 'trace' => explode("\n", $e->getTraceAsString())], 500)
            : $response->status(500)->header('Content-Type', 'text/plain; charset=utf-8')->body($detail);
    } else {
        $response = $wantsJson
            ? $response->json(['error' => 'Error interno del servidor.'], 500)
            : $response->status(500)->body('500 — Error interno del servidor.');
    }

    $response->send();
});

// ---- Sesión -------------------------------------------------------------

Session::start();

// ---- Enrutamiento -------------------------------------------------------

$router = new Router();
require __DIR__ . '/../routes/web.php';

$request = Request::capture();
$response = $router->dispatch($request);
$response->send();
