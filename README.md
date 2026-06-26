# Micro-framework MVC en PHP puro — Hospital General Atlántida

Esqueleto de un micro-framework MVC en **PHP 8.2+**, sin Symfony, Laravel ni ningún
framework. Solo PHP y Composer para el autoload PSR-4 (cero dependencias en runtime).

## Requisitos

- PHP **8.2 o superior** con extensiones `pdo_mysql` y `json`.
- MariaDB (o MySQL) accesible.
- Composer (solo para generar el autoload).

## Puesta en marcha

```bash
# 1. Instalar el autoload (no hay dependencias de runtime).
composer install

# 2. Configurar el entorno.
cp .env.example .env
#   editá .env con tus credenciales de base de datos.

# 3. Crear el esquema.
mysql -u root -p atlantida < schema.sql

# 4. Levantar el servidor de desarrollo (document root = public/).
php -S localhost:8000 -t public
```

Abrí <http://localhost:8000/usuarios>.

> **Document root = `public/`.** En producción (Apache/Nginx) apuntá el document root a
> `public/`; todo lo demás queda fuera del alcance del navegador. Para Apache se incluye un
> `public/.htaccess` que redirige todo al front controller.

## Estructura

```
public/index.php      Front controller — único punto de entrada.
public/css/app.css    Hoja de estilos del dashboard (organizada por secciones).
core/                 El framework (namespace Core\).
app/Controllers       Controladores (namespace App\Controllers).
app/Models            Modelos Active Record (namespace App\Models).
app/Views             Plantillas PHP + layouts.
config/               Configuración estructurada leída del .env.
routes/web.php        Definición de rutas.
storage/logs/app.log  Log de la aplicación.
schema.sql            Esquema de base de datos (no hay migraciones aún).
seed.sql              5 usuarios de ejemplo (contraseñas hasheadas).
```

## Interfaz (dashboard)

La UI sigue un estilo de panel de administración: **sidebar** de navegación, **topbar**
con buscador y usuario, y un área de contenido a base de **tarjetas**. Todo el CSS vive en
`public/css/app.css`, organizado por secciones numeradas (tokens de diseño, layout,
sidebar, topbar, tarjetas, tablas, formularios, botones, badges, donut, utilidades). El
layout `app/Views/layouts/app.php` arma el shell y resalta el ítem de menú activo según la
variable `$active` que declara cada vista.

## Componentes del core

| Clase / archivo        | Rol |
| ---------------------- | --- |
| `Core\Env`             | Cargador nativo de `.env`. `Env::get($k, $default)`. |
| `Core\Database`        | Singleton PDO perezoso + transacciones. |
| `Core\QueryBuilder`    | Constructor de consultas fluido, siempre con placeholders. |
| `Core\Model`           | Active Record ligero (sin relaciones automáticas). |
| `Core\Router`          | Rutas con `{param}` y cadena de middleware. |
| `Core\Request`         | Envuelve GET/POST/JSON; verifica CSRF. |
| `Core\Response`        | Construcción y envío de la respuesta. |
| `Core\View`            | Render de plantillas con layouts y output buffering. |
| `Core\Logger`          | Log a archivo; nunca registra contraseñas. |
| `Core\Session`         | Sesión segura + flash. |
| `core/helpers.php`     | `e()`, `csrf_token()`, `csrf_field()`, `old()`. |

## Seguridad incluida en v1

- **Prepared statements siempre**: el `QueryBuilder` nunca interpola valores.
- **CSRF**: `csrf_field()` en formularios; `Request::verifyCsrf()` se valida en el `store`.
- **Hash de contraseñas** con `password_hash($pw, PASSWORD_DEFAULT)`.
- **Sesión endurecida**: cookies `httponly`, `samesite=Lax`, y `secure` en producción.
- **`$hidden`**: el `password` nunca aparece en `toArray()` ni en JSON, ni en los logs.
- **Manejo de errores**: en `local` se muestra el error real; en `production`, un mensaje
  genérico. Todo se envía al `Logger`.

## El módulo de usuarios de punta a punta

| Método | Ruta                | Acción |
| ------ | ------------------- | ------ |
| GET    | `/`                 | `DashboardController@index` — resumen con datos reales de usuarios. |
| GET    | `/usuarios`         | `UsuarioController@index` — listado ordenado por nombre. |
| GET    | `/usuarios/crear`   | `UsuarioController@create` — formulario de alta. |
| POST   | `/usuarios`         | `UsuarioController@store` — alta (CSRF, validación inline, email único, hash, transacción). |
| GET    | `/usuarios/{id}`    | `UsuarioController@show` — ficha; 404 si no existe. |

El `store` envuelve el alta en una **transacción** a propósito: deja listo el patrón para
cuando un alta tenga que tocar varias tablas (p. ej. usuario + asignación de rol).

## Hacia el futuro: roles y permisos (NO implementado en v1)

El RBAC está **implementado** (ver sección siguiente). Se modela así:

- **Esquema RBAC**: tablas `roles`, `permisos` y pivots `rol_usuario` y `permiso_rol`
  (un usuario tiene muchos roles; un rol agrupa muchos permisos), más `intentos_login`
  para el throttle. Todo en `schema.sql`.
- **`AuthMiddleware`**: usa el hook de middleware del `Router` (tercer argumento de cada
  ruta) para exigir sesión iniciada.
- **Autorización**: helper `puede(string $clave): bool` + middleware `RequierePermiso`
  por ruta. El admin se modela como un **rol** con `es_superadmin = 1` (no hay columna
  `es_admin`); el superadmin saltea toda verificación.
- **Login**: `AuthController` valida con `password_verify()`, regenera la sesión
  (`Session::regenerate()`) y actualiza `usuarios.ultimo_acceso`.

## Autenticación y RBAC

1. Cargá el esquema y el seed de roles/permisos:

   ```bash
   mysql -u root -p atlantida < schema.sql
   mysql -u root -p atlantida < seed_rbac.sql
   ```

2. Creá el primer superadmin (interactivo; no se commitean hashes):

   ```bash
   php bin/usuario-admin.php
   ```

   Pide nombre, email y contraseña, crea el usuario (`activo = 1`, hash bcrypt) y le
   asigna el rol **Superadmin**. Si el email ya existe, lo promueve.

3. Entrá por `GET /login`. Las rutas protegidas redirigen ahí si no hay sesión.

**Permisos** (convención `recurso.accion`): se siembran en `seed_rbac.sql`
(`dashboard.ver`, `usuarios.ver|crear|editar|eliminar|gestionar`, `roles.ver|gestionar`).
No hay CRUD de permisos: el admin solo decide qué permisos tiene cada rol, desde
`GET /roles`. Las vistas muestran/ocultan acciones con `puede(...)`.

**Seguridad del login**: mensaje genérico ante cualquier fallo (no filtra si el email
existe), `password_verify()` constante contra un hash dummy cuando el usuario no existe,
y throttle por `(email, ip)` que bloquea 15 min tras 5 intentos fallidos. `logout` es
solo `POST` con CSRF.

## Límites a propósito en esta versión

- Sin ORM con relaciones automáticas ni eager loading.
- Sin sistema de validación de formularios (solo `if` inline).
- Sin contenedor de inyección de dependencias.
- Sin migraciones (por ahora `schema.sql` + `seed_rbac.sql`).
- Sin CRUD de permisos (se siembran), sin permisos a nivel de registro, sin jerarquía
  de roles, sin recuperación por correo / auto-registro / "recordarme".
- Sin motor de plantillas compilado tipo Blade.
