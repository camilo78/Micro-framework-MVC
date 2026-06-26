<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;
use Core\QueryBuilder;

/**
 * Usuario — entidad fundacional del sistema. Mapea a la tabla `usuarios`.
 * La columna password está oculta para que nunca se filtre vía toArray()
 * ni en respuestas JSON.
 *
 * Incluye los métodos de autorización (roles/permisos). Son explícitos
 * (sin magia de relaciones) y cachean por instancia para no reconsultar
 * dentro del mismo request.
 */
final class Usuario extends Model
{
    protected static string $table = 'usuarios';

    protected static string $primaryKey = 'id';

    /** @var string[] */
    protected array $fillable = ['nombre', 'email', 'password', 'activo'];

    /** @var string[] */
    protected array $hidden = ['password'];

    /** @var array<int, array<string, mixed>>|null Caché de roles por instancia. */
    private ?array $rolesCache = null;

    /** @var string[]|null Caché de claves de permiso por instancia. */
    private ?array $permisosCache = null;

    // ---- Autorización ---------------------------------------------------

    /**
     * Roles del usuario (vía rol_usuario). Cada fila trae id, nombre y
     * es_superadmin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function roles(): array
    {
        if ($this->rolesCache !== null) {
            return $this->rolesCache;
        }

        return $this->rolesCache = (new QueryBuilder())
            ->table('rol_usuario')
            ->join('roles', 'rol_usuario.rol_id', '=', 'roles.id')
            ->select(['roles.id', 'roles.nombre', 'roles.es_superadmin'])
            ->where('rol_usuario.usuario_id', '=', $this->id)
            ->orderBy('roles.nombre', 'ASC')
            ->get();
    }

    /**
     * Unión de las claves de permiso de todos los roles del usuario.
     *
     * @return string[]
     */
    public function permisos(): array
    {
        if ($this->permisosCache !== null) {
            return $this->permisosCache;
        }

        $rolIds = array_map(static fn (array $r): int => (int) $r['id'], $this->roles());

        if ($rolIds === []) {
            return $this->permisosCache = [];
        }

        $rows = (new QueryBuilder())
            ->table('permiso_rol')
            ->join('permisos', 'permiso_rol.permiso_id', '=', 'permisos.id')
            ->select('permisos.clave')
            ->whereIn('permiso_rol.rol_id', $rolIds)
            ->get();

        return $this->permisosCache = array_values(array_unique(array_column($rows, 'clave')));
    }

    public function esSuperadmin(): bool
    {
        foreach ($this->roles() as $rol) {
            if ((int) $rol['es_superadmin'] === 1) {
                return true;
            }
        }

        return false;
    }

    public function tieneRol(string $nombre): bool
    {
        foreach ($this->roles() as $rol) {
            if ($rol['nombre'] === $nombre) {
                return true;
            }
        }

        return false;
    }

    /**
     * ¿El usuario puede ejecutar la acción del permiso dado?
     * Superadmin pasa siempre (bypass); el resto, solo si tiene la clave.
     */
    public function puede(string $clavePermiso): bool
    {
        if ($this->esSuperadmin()) {
            return true;
        }

        return in_array($clavePermiso, $this->permisos(), true);
    }
}
