<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use Core\Database;
use Core\Logger;
use Core\QueryBuilder;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;
use Throwable;

/**
 * Gestión de roles y sus permisos. Protegido por `roles.ver` / `roles.gestionar`
 * a nivel de ruta. Los roles `es_superadmin` no se pueden editar ni eliminar
 * desde la UI (candado de seguridad).
 */
final class RolController
{
    private View $view;

    public function __construct()
    {
        $this->view = new View();
    }

    public function index(): Response
    {
        $roles = Rol::query()->orderBy('nombre', 'ASC')->get();

        return (new Response())->body(
            $this->view->render('roles.index', ['roles' => $roles])
        );
    }

    public function create(): Response
    {
        return (new Response())->body(
            $this->view->render('roles.create', [
                'permisos' => $this->todosLosPermisos(),
            ])
        );
    }

    public function store(Request $request): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $nombre = trim((string) $request->input('nombre', ''));
        $descripcion = trim((string) $request->input('descripcion', ''));
        $permisoIds = $this->permisoIdsDe($request);

        $errors = $this->validar($nombre, null);
        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('_old_input', ['nombre' => $nombre, 'descripcion' => $descripcion]);

            return (new Response())->redirect('/roles/crear');
        }

        try {
            Database::beginTransaction();

            $rol = Rol::create([
                'nombre'        => $nombre,
                'descripcion'   => $descripcion !== '' ? $descripcion : null,
                'es_superadmin' => 0,
            ]);

            $this->sincronizarPermisos((int) $rol->id, $permisoIds);

            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            Logger::error('Error al crear rol', ['nombre' => $nombre, 'message' => $e->getMessage()]);
            Session::flash('errors', ['general' => 'No se pudo crear el rol. Intentá de nuevo.']);

            return (new Response())->redirect('/roles/crear');
        }

        Session::flash('success', 'Rol creado correctamente.');

        return (new Response())->redirect('/roles');
    }

    public function edit(int $id): Response
    {
        $rol = Rol::find($id);

        if ($rol === null) {
            return (new Response())->status(404)->body($this->view->render('errors.404', []));
        }

        // Candado: los roles superadmin no se editan desde la UI.
        if ((int) $rol->es_superadmin === 1) {
            return (new Response())->status(403)->body($this->view->render('errors.403', []));
        }

        return (new Response())->body(
            $this->view->render('roles.edit', [
                'rol'       => $rol->toArray(),
                'permisos'  => $this->todosLosPermisos(),
                'asignados' => $rol->permisos(),
            ])
        );
    }

    public function update(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $rol = Rol::find($id);

        if ($rol === null) {
            return (new Response())->status(404)->body($this->view->render('errors.404', []));
        }

        if ((int) $rol->es_superadmin === 1) {
            return (new Response())->status(403)->body($this->view->render('errors.403', []));
        }

        $nombre = trim((string) $request->input('nombre', ''));
        $descripcion = trim((string) $request->input('descripcion', ''));
        $permisoIds = $this->permisoIdsDe($request);

        $errors = $this->validar($nombre, $id);
        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('_old_input', ['nombre' => $nombre, 'descripcion' => $descripcion]);

            return (new Response())->redirect('/roles/' . $id . '/editar');
        }

        try {
            Database::beginTransaction();

            Rol::query()->where('id', '=', $id)->update([
                'nombre'      => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
            ]);

            $this->sincronizarPermisos($id, $permisoIds);

            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            Logger::error('Error al actualizar rol', ['id' => $id, 'message' => $e->getMessage()]);
            Session::flash('errors', ['general' => 'No se pudo actualizar el rol. Intentá de nuevo.']);

            return (new Response())->redirect('/roles/' . $id . '/editar');
        }

        Session::flash('success', 'Rol actualizado correctamente.');

        return (new Response())->redirect('/roles');
    }

    public function destroy(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $rol = Rol::find($id);

        if ($rol === null) {
            return (new Response())->status(404)->body($this->view->render('errors.404', []));
        }

        if ((int) $rol->es_superadmin === 1) {
            return (new Response())->status(403)->body($this->view->render('errors.403', []));
        }

        // Las FKs ON DELETE CASCADE limpian permiso_rol y rol_usuario.
        $rol->delete();

        Session::flash('success', 'Rol eliminado correctamente.');

        return (new Response())->redirect('/roles');
    }

    // ---- Helpers --------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    private function todosLosPermisos(): array
    {
        return Permiso::query()->orderBy('clave', 'ASC')->get();
    }

    /** @return int[] */
    private function permisoIdsDe(Request $request): array
    {
        $raw = $request->input('permisos', []);

        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $raw)));
    }

    /** @return array<string, string> */
    private function validar(string $nombre, ?int $excluirId): array
    {
        $errors = [];

        if ($nombre === '') {
            $errors['nombre'] = 'El nombre del rol es obligatorio.';

            return $errors;
        }

        $existente = Rol::where('nombre', $nombre)->first();
        if ($existente !== null && (int) $existente['id'] !== $excluirId) {
            $errors['nombre'] = 'Ya existe un rol con ese nombre.';
        }

        return $errors;
    }

    /**
     * Reemplaza el conjunto de permisos del rol por los IDs dados.
     * Integridad: solo se insertan IDs de permisos que existen de verdad
     * (se descarta cualquier ID inventado que venga del form).
     * @param int[] $permisoIds
     */
    private function sincronizarPermisos(int $rolId, array $permisoIds): void
    {
        $validos = array_map(
            static fn (array $p): int => (int) $p['id'],
            Permiso::query()->select('id')->get()
        );
        $permisoIds = array_values(array_intersect($permisoIds, $validos));

        (new QueryBuilder())->table('permiso_rol')->where('rol_id', '=', $rolId)->delete();

        foreach ($permisoIds as $permisoId) {
            (new QueryBuilder())->table('permiso_rol')->insert([
                'rol_id'     => $rolId,
                'permiso_id' => $permisoId,
            ]);
        }
    }
}
