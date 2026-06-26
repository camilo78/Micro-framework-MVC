<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Request;
use Core\Response;
use Core\View;

/**
 * Exige un permiso concreto. Se construye con la clave del permiso y se usa
 * como objeto invocable en la lista de middleware:
 *
 *   new RequierePermiso('usuarios.crear')
 *
 * Si el usuario actual no puede (el superadmin siempre puede, vía el bypass
 * de Usuario::puede()), responde 403 y el Router corta la cadena.
 *
 * Va siempre después de AuthMiddleware en la ruta, así que cuando corre ya
 * hay un usuario en sesión.
 */
final class RequierePermiso
{
    public function __construct(private readonly string $clave)
    {
    }

    public function __invoke(Request $request): ?Response
    {
        if (puede($this->clave)) {
            return null;
        }

        return (new Response())
            ->status(403)
            ->body((new View())->render('errors.403', []));
    }
}
