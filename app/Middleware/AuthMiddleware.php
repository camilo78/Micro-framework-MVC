<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Request;
use Core\Response;
use Core\Session;

/**
 * Exige sesión iniciada. Se usa como objeto invocable en la lista de
 * middleware de una ruta; si no hay usuario en sesión, devuelve una Response
 * de redirección a /login y el Router corta la cadena.
 */
final class AuthMiddleware
{
    public function __invoke(Request $request): ?Response
    {
        if (Session::get('usuario_id') === null) {
            return (new Response())->redirect('/login');
        }

        return null;
    }
}
