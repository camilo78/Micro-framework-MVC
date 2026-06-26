<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Permiso — una capacidad nombrada con la convención `recurso.accion`
 * (ej.: `usuarios.crear`). No hay CRUD de permisos: se siembran a medida
 * que se construyen módulos.
 */
final class Permiso extends Model
{
    protected static string $table = 'permisos';

    protected static string $primaryKey = 'id';

    /** @var string[] */
    protected array $fillable = ['clave', 'descripcion'];
}
