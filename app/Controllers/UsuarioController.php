<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use Core\Database;
use Core\Logger;
use Core\QueryBuilder;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;
use Throwable;

/**
 * CRUD de usuarios — módulo de referencia para el resto del sistema.
 */
final class UsuarioController
{
    private View $view;

    public function __construct()
    {
        $this->view = new View();
    }

    public function index(): Response
    {
        $usuarios = Usuario::query()
            ->orderBy('nombre', 'ASC')
            ->get();

        return (new Response())->body(
            $this->view->render('usuarios.index', ['usuarios' => $usuarios])
        );
    }

    public function show(int $id): Response
    {
        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body(
                $this->view->render('errors.404', [])
            );
        }

        // toArray() respeta $hidden, por lo que el password nunca llega a la vista.
        return (new Response())->body(
            $this->view->render('usuarios.show', ['usuario' => $usuario->toArray()])
        );
    }

    public function create(): Response
    {
        return (new Response())->body(
            $this->view->render('usuarios.create', [])
        );
    }

    public function store(Request $request): Response
    {
        // 1. Verificar CSRF.
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $nombre = trim((string) $request->input('nombre', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $activo = $request->input('activo') !== null ? 1 : 0;

        // 2. Validación de campos requeridos (sin framework de validación).
        $errors = [];
        if ($nombre === '') {
            $errors['nombre'] = 'El nombre es obligatorio.';
        }
        if ($email === '') {
            $errors['email'] = 'El email es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El email no es válido.';
        }
        if ($password === '') {
            $errors['password'] = 'La contraseña es obligatoria.';
        }

        // 3. Verificar unicidad del email.
        if (!isset($errors['email'])) {
            $existing = Usuario::where('email', $email)->first();
            if ($existing !== null) {
                $errors['email'] = 'Ya existe un usuario con ese email.';
            }
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            // Nunca re-flashear la contraseña.
            Session::flash('_old_input', ['nombre' => $nombre, 'email' => $email, 'activo' => $activo]);

            return (new Response())->redirect('/usuarios/crear');
        }

        // 4. Hashear la contraseña.
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // 5. Envolver la creación en una transacción — preparado para inserciones
        //    multi-tabla (ej.: usuario + asignación de rol) en la capa RBAC futura.
        try {
            Database::beginTransaction();

            $usuario = Usuario::create([
                'nombre'   => $nombre,
                'email'    => $email,
                'password' => $hash,
                'activo'   => $activo,
            ]);

            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();

            // 6. Loguear sin incluir nunca la contraseña.
            Logger::error('Error al crear usuario', [
                'email'   => $email,
                'message' => $e->getMessage(),
            ]);

            Session::flash('errors', ['general' => 'No se pudo crear el usuario. Intentá de nuevo.']);
            Session::flash('_old_input', ['nombre' => $nombre, 'email' => $email, 'activo' => $activo]);

            return (new Response())->redirect('/usuarios/crear');
        }

        return (new Response())->redirect('/usuarios/' . $usuario->id);
    }

    public function edit(int $id): Response
    {
        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body(
                $this->view->render('errors.404', [])
            );
        }

        // Roles para los checkboxes (la vista los muestra solo si el usuario
        // actual tiene 'usuarios.gestionar'). $asignados marca los ya puestos.
        $roles = Rol::query()->orderBy('nombre', 'ASC')->get();
        $asignados = array_map(static fn (array $r): int => (int) $r['id'], $usuario->roles());

        return (new Response())->body(
            $this->view->render('usuarios.edit', [
                'usuario'   => $usuario->toArray(),
                'roles'     => $roles,
                'asignados' => $asignados,
            ])
        );
    }

    public function update(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body(
                $this->view->render('errors.404', [])
            );
        }

        $nombre = trim((string) $request->input('nombre', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $activo = $request->input('activo') !== null ? 1 : 0;

        // En edición la contraseña es opcional: en blanco conserva la actual.
        $errors = [];
        if ($nombre === '') {
            $errors['nombre'] = 'El nombre es obligatorio.';
        }
        if ($email === '') {
            $errors['email'] = 'El email es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El email no es válido.';
        }

        // Unicidad de email, excluyendo al propio usuario.
        if (!isset($errors['email'])) {
            $existing = Usuario::where('email', $email)->first();
            if ($existing !== null && (int) $existing['id'] !== $id) {
                $errors['email'] = 'Ya existe un usuario con ese email.';
            }
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('_old_input', ['nombre' => $nombre, 'email' => $email, 'activo' => $activo]);

            return (new Response())->redirect('/usuarios/' . $id . '/editar');
        }

        $data = [
            'nombre' => $nombre,
            'email'  => $email,
            'activo' => $activo,
        ];
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            Database::beginTransaction();

            Usuario::query()->where('id', '=', $id)->update($data);

            // Sincronizar roles solo si el usuario actual puede gestionarlos.
            if (puede('usuarios.gestionar')) {
                $this->sincronizarRoles($id, $request);
            }

            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();

            Logger::error('Error al actualizar usuario', [
                'id'      => $id,
                'message' => $e->getMessage(),
            ]);

            Session::flash('errors', ['general' => 'No se pudo actualizar el usuario. Intentá de nuevo.']);
            Session::flash('_old_input', ['nombre' => $nombre, 'email' => $email, 'activo' => $activo]);

            return (new Response())->redirect('/usuarios/' . $id . '/editar');
        }

        Session::flash('success', 'Usuario actualizado correctamente.');

        return (new Response())->redirect('/usuarios/' . $id);
    }

    /**
     * Reseteo de contraseña — formulario aparte en usuarios/edit.php.
     * En blanco no aplica (eso lo hace el form de edición); acá la contraseña
     * es obligatoria y se vuelve a pedir confirmada.
     */
    public function resetPassword(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body($this->view->render('errors.404', []));
        }

        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');

        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($password !== $confirm) {
            $errors['password'] = 'Las contraseñas no coinciden.';
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);

            return (new Response())->redirect('/usuarios/' . $id . '/editar');
        }

        Usuario::query()
            ->where('id', '=', $id)
            ->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);

        Session::flash('success', 'Contraseña actualizada correctamente.');

        return (new Response())->redirect('/usuarios/' . $id . '/editar');
    }

    /**
     * Reemplaza el conjunto de roles del usuario por los enviados en el form.
     *
     * Aplica dos controles de seguridad:
     *  - Integridad: solo se aceptan IDs de roles que existen de verdad.
     *  - Anti-escalada: solo un superadmin puede otorgar (o quitar) el rol
     *    Superadmin. Para un actor no-superadmin se descartan los roles
     *    superadmin entrantes y se preservan los que el usuario ya tenía.
     */
    private function sincronizarRoles(int $usuarioId, Request $request): void
    {
        $raw = $request->input('roles', []);
        $solicitados = is_array($raw)
            ? array_values(array_unique(array_map('intval', $raw)))
            : [];

        // Mapa id => es_superadmin de los roles existentes (integridad).
        $esSuperPorId = [];
        foreach (Rol::query()->select(['id', 'es_superadmin'])->get() as $rol) {
            $esSuperPorId[(int) $rol['id']] = (int) $rol['es_superadmin'] === 1;
        }
        $solicitados = array_values(array_filter(
            $solicitados,
            static fn (int $id): bool => isset($esSuperPorId[$id])
        ));

        // Anti-escalada de privilegios.
        if (!(usuario_actual()?->esSuperadmin() ?? false)) {
            $solicitados = array_values(array_filter(
                $solicitados,
                static fn (int $id): bool => !$esSuperPorId[$id]
            ));

            $superActuales = array_map(
                static fn (array $f): int => (int) $f['rol_id'],
                (new QueryBuilder())
                    ->table('rol_usuario')
                    ->select('rol_usuario.rol_id')
                    ->join('roles', 'rol_usuario.rol_id', '=', 'roles.id')
                    ->where('rol_usuario.usuario_id', '=', $usuarioId)
                    ->where('roles.es_superadmin', '=', 1)
                    ->get()
            );

            $solicitados = array_values(array_unique(array_merge($solicitados, $superActuales)));
        }

        (new QueryBuilder())->table('rol_usuario')->where('usuario_id', '=', $usuarioId)->delete();

        foreach ($solicitados as $rolId) {
            (new QueryBuilder())->table('rol_usuario')->insert([
                'usuario_id' => $usuarioId,
                'rol_id'     => $rolId,
            ]);
        }
    }

    public function toggle(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body(
                $this->view->render('errors.404', [])
            );
        }

        $nuevoEstado = (int) $usuario->activo === 1 ? 0 : 1;
        Usuario::query()->where('id', '=', $id)->update(['activo' => $nuevoEstado]);

        Session::flash('success', $nuevoEstado === 1 ? 'Usuario activado.' : 'Usuario inactivado.');

        return (new Response())->redirect('/usuarios');
    }

    public function destroy(Request $request, int $id): Response
    {
        if (!$request->verifyCsrf()) {
            return (new Response())->status(419)->body('Token CSRF inválido.');
        }

        $usuario = Usuario::find($id);

        if ($usuario === null) {
            return (new Response())->status(404)->body(
                $this->view->render('errors.404', [])
            );
        }

        $usuario->delete();

        Session::flash('success', 'Usuario eliminado correctamente.');

        return (new Response())->redirect('/usuarios');
    }
}
