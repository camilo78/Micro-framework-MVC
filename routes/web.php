<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\RolController;
use App\Controllers\UsuarioController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RequierePermiso;
use Core\Router;

/**
 * Rutas web.
 *
 * El tercer argumento de cada ruta es la lista de middleware. Se instancian
 * directo (son objetos invocables): AuthMiddleware exige sesión; RequierePermiso
 * exige un permiso concreto (el superadmin lo saltea). Un middleware que
 * devuelve una Response corta la cadena.
 *
 * @var Router $router
 */

// ---- Autenticación (sin middleware) -------------------------------------
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], [new AuthMiddleware()]);

// ---- Dashboard ----------------------------------------------------------
$router->get('/', [DashboardController::class, 'index'],
    [new AuthMiddleware(), new RequierePermiso('dashboard.ver')]);

// ---- Usuarios -----------------------------------------------------------
$router->get('/usuarios', [UsuarioController::class, 'index'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.ver')]);
$router->get('/usuarios/crear', [UsuarioController::class, 'create'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.crear')]);
$router->post('/usuarios', [UsuarioController::class, 'store'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.crear')]);
$router->get('/usuarios/{id}', [UsuarioController::class, 'show'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.ver')]);
$router->get('/usuarios/{id}/editar', [UsuarioController::class, 'edit'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.editar')]);
$router->put('/usuarios/{id}', [UsuarioController::class, 'update'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.editar')]);
$router->post('/usuarios/{id}/password', [UsuarioController::class, 'resetPassword'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.editar')]);
$router->patch('/usuarios/{id}/estado', [UsuarioController::class, 'toggle'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.editar')]);
$router->delete('/usuarios/{id}', [UsuarioController::class, 'destroy'],
    [new AuthMiddleware(), new RequierePermiso('usuarios.eliminar')]);

// ---- Roles --------------------------------------------------------------
$router->get('/roles', [RolController::class, 'index'],
    [new AuthMiddleware(), new RequierePermiso('roles.ver')]);
$router->get('/roles/crear', [RolController::class, 'create'],
    [new AuthMiddleware(), new RequierePermiso('roles.gestionar')]);
$router->post('/roles', [RolController::class, 'store'],
    [new AuthMiddleware(), new RequierePermiso('roles.gestionar')]);
$router->get('/roles/{id}/editar', [RolController::class, 'edit'],
    [new AuthMiddleware(), new RequierePermiso('roles.gestionar')]);
$router->put('/roles/{id}', [RolController::class, 'update'],
    [new AuthMiddleware(), new RequierePermiso('roles.gestionar')]);
$router->delete('/roles/{id}', [RolController::class, 'destroy'],
    [new AuthMiddleware(), new RequierePermiso('roles.gestionar')]);
