<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;
use Core\QueryBuilder;

/**
 * Rol — agrupa permisos (muchos-a-muchos vía permiso_rol) y se asigna a
 * usuarios (muchos-a-muchos vía rol_usuario). Sin relaciones automáticas.
 */
final class Rol extends Model
{
    protected static string $table = 'roles';

    protected static string $primaryKey = 'id';

    /** @var string[] */
    protected array $fillable = ['nombre', 'descripcion', 'es_superadmin'];

    /**
     * Claves de permiso de este rol (vía permiso_rol). Método explícito,
     * sin eager loading.
     *
     * @return string[]
     */
    public function permisos(): array
    {
        $rows = (new QueryBuilder())
            ->table('permiso_rol')
            ->join('permisos', 'permiso_rol.permiso_id', '=', 'permisos.id')
            ->select('permisos.clave')
            ->where('permiso_rol.rol_id', '=', $this->id)
            ->orderBy('permisos.clave', 'ASC')
            ->get();

        return array_column($rows, 'clave');
    }
}
