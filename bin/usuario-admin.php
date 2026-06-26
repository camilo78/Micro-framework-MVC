#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * CLI — crea (o promueve) un usuario al rol Superadmin.
 *
 *   php bin/usuario-admin.php
 *
 * Pide nombre, email y contraseña por consola. Si el email ya existe, lo
 * promueve a Superadmin en vez de crearlo. No commitea hashes conocidos: la
 * contraseña se ingresa interactivamente y se hashea con password_hash().
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Rol;
use App\Models\Usuario;
use Core\Database;
use Core\Env;
use Core\QueryBuilder;

Env::load(__DIR__ . '/../.env');

function leer(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);

    return $line === false ? '' : trim($line);
}

function leerOculto(string $label): string
{
    fwrite(STDOUT, $label);

    $esTty = function_exists('stream_isatty') && @stream_isatty(STDIN);
    if ($esTty) {
        shell_exec('stty -echo 2>/dev/null');
    }

    $line = fgets(STDIN);

    if ($esTty) {
        shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, "\n");
    }

    return $line === false ? '' : trim($line);
}

function fallar(string $msg): never
{
    fwrite(STDERR, "✖ {$msg}\n");
    exit(1);
}

// El rol Superadmin debe existir (viene de seed_rbac.sql).
$rolSuper = Rol::where('es_superadmin', 1)->first();
if ($rolSuper === null) {
    fallar('No existe ningún rol con es_superadmin = 1. Cargá seed_rbac.sql primero.');
}
$rolSuperId = (int) $rolSuper['id'];

fwrite(STDOUT, "== Crear / promover usuario Superadmin ==\n");
$nombre = leer('Nombre: ');
$email = leer('Email: ');

if ($nombre === '') {
    fallar('El nombre es obligatorio.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fallar('El email no es válido.');
}

$existente = Usuario::where('email', $email)->first();

if ($existente !== null) {
    $usuarioId = (int) $existente['id'];
    asignarSuperadmin($usuarioId, $rolSuperId);
    fwrite(STDOUT, "✔ El usuario «{$email}» ya existía; fue promovido a Superadmin.\n");
    exit(0);
}

$password = leerOculto('Contraseña: ');
if (strlen($password) < 8) {
    fallar('La contraseña debe tener al menos 8 caracteres.');
}

try {
    Database::beginTransaction();

    $usuario = Usuario::create([
        'nombre'   => $nombre,
        'email'    => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'activo'   => 1,
    ]);

    asignarSuperadmin((int) $usuario->id, $rolSuperId);

    Database::commit();
} catch (Throwable $e) {
    Database::rollBack();
    fallar('No se pudo crear el usuario: ' . $e->getMessage());
}

fwrite(STDOUT, "✔ Usuario «{$email}» creado y asignado al rol Superadmin.\n");
exit(0);

/** Asigna el rol superadmin al usuario, evitando duplicar la fila. */
function asignarSuperadmin(int $usuarioId, int $rolId): void
{
    $existe = (new QueryBuilder())
        ->table('rol_usuario')
        ->where('usuario_id', '=', $usuarioId)
        ->where('rol_id', '=', $rolId)
        ->first();

    if ($existe === null) {
        (new QueryBuilder())
            ->table('rol_usuario')
            ->insert(['usuario_id' => $usuarioId, 'rol_id' => $rolId]);
    }
}
