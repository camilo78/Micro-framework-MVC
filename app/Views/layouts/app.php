<?php
/**
 * Layout principal — shell del dashboard (sidebar + topbar + contenido).
 *
 * Variables esperadas:
 *   $content  string  HTML ya renderizado de la vista.
 *   $title    string  Título de la pestaña (opcional).
 *   $active   string  Slug del ítem de navegación activo (opcional).
 */
$content = $content ?? '';
$active = $active ?? '';

// Mensajes flash de un solo request. Se renderizan como SweetAlert al final
// del layout. getFlash() no es destructivo, por lo que cada vista que
// necesite el dato puntual puede seguir leyéndolo.
$flashSuccess = \Core\Session::getFlash('success');
$flashErrors = \Core\Session::getFlash('errors', []);
$flashError = is_array($flashErrors) ? ($flashErrors['general'] ?? null) : null;

/** Íconos de Tabler Icons (webfont), indexados por clave de navegación. */
$icons = [
    'dashboard' => 'layout-dashboard',
    'usuarios'  => 'users',
    'roles'     => 'shield',
    'settings'  => 'settings',
    'help'      => 'help-circle',
];

/**
 * Navegación. 'perm' es el permiso necesario para ver el ítem (null = visible
 * siempre). 'disabled' marca placeholders sin ruta todavía. Los ítems con
 * permiso se filtran con puede() al renderizar.
 */
$navGroups = [
    'Menú' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/',         'perm' => 'dashboard.ver'],
        ['key' => 'usuarios',  'label' => 'Usuarios',  'href' => '/usuarios', 'perm' => 'usuarios.ver'],
        ['key' => 'roles',     'label' => 'Roles',     'href' => '/roles',    'perm' => 'roles.ver'],
    ],
    'Otros' => [
        ['key' => 'settings', 'label' => 'Configuración', 'href' => '#', 'disabled' => true],
        ['key' => 'help',     'label' => 'Ayuda',         'href' => '#', 'disabled' => true],
    ],
];

// Iniciales y nombre del usuario en sesión para la topbar.
$usuarioActual = usuario_actual();
$nombreActual = (string) ($usuarioActual?->nombre ?? '');
$partesNombre = preg_split('/\s+/', trim($nombreActual)) ?: [];
$inicialesActual = strtoupper(
    mb_substr($partesNombre[0] ?? '', 0, 1) . mb_substr(end($partesNombre) ?: '', 0, 1)
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) ? e($title) : 'Hospital General Atlántida' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/tabler-icons/tabler-icons.min.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/vendor/sweetalert2/sweetalert2.min.js"></script>
    <script>
        // Restaura el estado plegado del sidebar antes de pintar para evitar
        // el parpadeo (FOUC). La clase vive en <html>.
        try {
            if (localStorage.getItem('sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
</head>
<body>
    <div class="app">
        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <div class="brand__logo">
                    <img src="/images/logo.png" alt="Logo de Hospital Atlantida" height="32">
                </div>
                <div class="brand__name">Hospital de Atlántida</div>
                <button class="sidebar__close" type="button" aria-label="Cerrar menú">
                    <i class="ti ti-x" aria-hidden="true"></i>
                </button>
            </div>

            <nav>
                <?php foreach ($navGroups as $section => $items): ?>
                    <div class="nav__group">
                        <div class="nav__section"><?= e($section) ?></div>
                        <?php foreach ($items as $item): ?>
                            <?php
                            // Ocultar ítems para los que el usuario no tiene permiso.
                            if (isset($item['perm']) && !puede($item['perm'])) {
                                continue;
                            }
                            $classes = 'nav__item';
                            if (($item['disabled'] ?? false)) {
                                $classes .= ' is-disabled';
                            } elseif ($item['key'] === $active) {
                                $classes .= ' is-active';
                            }
                            ?>
                            <a class="<?= $classes ?>" href="<?= e($item['href']) ?>">
                                <i class="ti ti-<?= e($icons[$item['key']] ?? 'point') ?>" aria-hidden="true"></i>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>
        </aside>

        <div class="main">
            <header class="topbar">
                <button class="topbar__menu" type="button" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
                    <i class="ti ti-menu-2" aria-hidden="true"></i>
                </button>
                <button class="topbar__collapse" type="button" aria-label="Plegar o expandir el menú" aria-controls="sidebar">
                    <i class="ti ti-layout-sidebar-left-collapse topbar__collapse-icon--collapse" aria-hidden="true"></i>
                    <i class="ti ti-layout-sidebar-left-expand topbar__collapse-icon--expand" aria-hidden="true"></i>
                </button>
                <div class="search">
                    <input type="text" placeholder="Buscar...">
                    <i class="ti ti-search search__icon" aria-hidden="true"></i>
                </div>
                <div class="topbar__right">
                    <div class="user">
                        <div class="user__avatar"><?= e($inicialesActual !== '' ? $inicialesActual : '?') ?></div>
                        <span><?= e($nombreActual) ?></span>
                    </div>
                    <form class="topbar__logout" method="POST" action="/logout">
                        <?= csrf_field() ?>
                        <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">
                            <i class="ti ti-logout" aria-hidden="true"></i>
                            <span>Salir</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="content">
                <?= $content ?>
            </main>

            <footer class="footer">
                &copy; <?= date('Y') ?> Hospital General Atlántida. Todos los derechos reservados.
            </footer>
        </div>

        <div class="sidebar-overlay" aria-hidden="true"></div>
    </div>

    <script>
        (function () {
            var btn = document.querySelector('.topbar__menu');
            var closeBtn = document.querySelector('.sidebar__close');
            var sidebar = document.getElementById('sidebar');
            var overlay = document.querySelector('.sidebar-overlay');
            if (!btn || !sidebar || !overlay) return;

            function open() {
                sidebar.classList.add('is-open');
                overlay.classList.add('is-visible');
                btn.setAttribute('aria-expanded', 'true');
            }
            function close() {
                sidebar.classList.remove('is-open');
                overlay.classList.remove('is-visible');
                btn.setAttribute('aria-expanded', 'false');
            }

            btn.addEventListener('click', function () {
                sidebar.classList.contains('is-open') ? close() : open();
            });
            overlay.addEventListener('click', close);
            if (closeBtn) closeBtn.addEventListener('click', close);
            sidebar.addEventListener('click', function (e) {
                if (e.target.closest('.nav__item')) close();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') close();
            });
        })();

        // Plegado del sidebar (solo iconos) en escritorio. El estado se
        // guarda en localStorage y se restaura en el <head> para evitar FOUC.
        (function () {
            var collapseBtn = document.querySelector('.topbar__collapse');
            if (!collapseBtn) return;

            collapseBtn.addEventListener('click', function () {
                var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                try {
                    localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
                } catch (e) {}
                collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            });
        })();
    </script>

    <script>
        // Confirmación de acciones destructivas con SweetAlert2.
        // form.submit() no dispara el evento 'submit', así que no hay bucle.
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches || !form.matches('[data-confirm="delete"]')) return;
            e.preventDefault();
            var name = form.getAttribute('data-confirm-name') || '';
            Swal.fire({
                icon: 'warning',
                title: name ? '¿Eliminar a ' + name + '?' : '¿Eliminar?',
                text: 'Esta acción no se puede deshacer.',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc2626',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (result.isConfirmed) form.submit();
            });
        });
    </script>

    <?php if ($flashSuccess !== null || $flashError !== null): ?>
    <script>
        (function () {
            <?php if ($flashError !== null): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: <?= json_encode((string) $flashError, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                confirmButtonText: 'Entendido'
            });
            <?php endif; ?>
            <?php if ($flashSuccess !== null): ?>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: <?= json_encode((string) $flashSuccess, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            <?php endif; ?>
        })();
    </script>
    <?php endif; ?>
</body>
</html>
