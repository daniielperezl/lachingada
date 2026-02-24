<?php
/**
 * La Chingada - Layout reutilizable del Panel Admin
 * Uso: renderAdminLayout('Título', function() { ... });
 */

function renderAdminLayout(string $pageTitle, callable $content, string $activePage = ''): void {
    $admin    = currentAdmin();
    $csrf     = adminCsrfToken();
    $siteName = getSetting('site_name', 'La Chingada');
    $logoUrl  = getSetting('logo', '') ? uploadUrl(getSetting('logo')) : ASSETS_URL . '/images/logo.svg';
    $installWarning = file_exists(SITE_PATH . '/install.php');

    // Contar reservas pendientes
    $pendingCount = 0;
    try {
        $row = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "reservations WHERE status = 'pending'");
        $pendingCount = (int)($row['c'] ?? 0);
    } catch (Exception $e) {}

    $navItems = [
        ['href' => ADMIN_URL . '/',               'icon' => 'dashboard', 'label' => 'Dashboard',     'key' => 'dashboard'],
        ['href' => ADMIN_URL . '/paginas.php',    'icon' => 'pages',     'label' => 'Páginas',        'key' => 'paginas'],
        ['href' => ADMIN_URL . '/menu.php',       'icon' => 'menu',      'label' => 'Menú',           'key' => 'menu'],
        ['href' => ADMIN_URL . '/reservas.php',   'icon' => 'calendar',  'label' => 'Reservas',       'key' => 'reservas', 'badge' => $pendingCount],
        ['href' => ADMIN_URL . '/galeria.php',    'icon' => 'gallery',   'label' => 'Galería',        'key' => 'galeria'],
        ['href' => ADMIN_URL . '/configuracion.php','icon'=>'settings',  'label' => 'Configuración',  'key' => 'configuracion'],
        ['href' => ADMIN_URL . '/seo.php',        'icon' => 'seo',       'label' => 'SEO & Pixels',   'key' => 'seo'],
    ];

    $icons = [
        'dashboard' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>',
        'pages'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>',
        'menu'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>',
        'calendar'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>',
        'gallery'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>',
        'settings'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.07,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/></svg>',
        'seo'       => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M9.5,3A6.5,6.5 0 0,1 16,9.5C16,11.11 15.41,12.59 14.44,13.73L14.71,14H15.5L20.5,19L19,20.5L14,15.5V14.71L13.73,14.44C12.59,15.41 11.11,16 9.5,16A6.5,6.5 0 0,1 3,9.5A6.5,6.5 0 0,1 9.5,3M9.5,5C7,5 5,7 5,9.5C5,12 7,14 9.5,14C12,14 14,12 14,9.5C14,7 12,5 9.5,5Z"/></svg>',
    ];

    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · Admin <?= e($siteName) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin.css?v=<?= APP_VERSION ?>">
</head>
<body>
<div class="admin-layout">

    <!-- ── SIDEBAR ── -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar__brand">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>" class="admin-sidebar__logo">
            <div class="admin-sidebar__brand-text">
                <strong><?= e($siteName) ?></strong>
                <span>Panel Admin</span>
            </div>
        </div>

        <nav class="admin-nav" role="navigation">
            <div class="admin-nav__section">Principal</div>
            <?php foreach ($navItems as $item): ?>
            <a href="<?= e($item['href']) ?>"
               class="admin-nav__item <?= $activePage === $item['key'] ? 'active' : '' ?>">
                <?= $icons[$item['icon']] ?? '' ?>
                <?= e($item['label']) ?>
                <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                <span class="admin-nav__badge"><?= $item['badge'] ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>

            <div class="admin-nav__section" style="margin-top:1rem;">Sitio</div>
            <a href="<?= SITE_URL ?>/" target="_blank" class="admin-nav__item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/></svg>
                Ver Sitio
            </a>
        </nav>

        <div class="admin-sidebar__footer">
            <div class="admin-sidebar__user">
                <div class="admin-sidebar__avatar"><?= mb_strtoupper(mb_substr($admin['username'], 0, 1)) ?></div>
                <div>
                    <div class="admin-sidebar__username"><?= e($admin['username']) ?></div>
                    <div class="admin-sidebar__role">Administrador</div>
                </div>
            </div>
            <a href="<?= ADMIN_URL ?>/logout.php" class="admin-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
                Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- Overlay para móvil -->
    <div id="sidebarOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:150;"
         onclick="document.getElementById('adminSidebar').classList.remove('open');this.style.display='none'"></div>

    <!-- ── MAIN ── -->
    <main class="admin-main">

        <!-- Topbar -->
        <header class="admin-topbar">
            <div class="admin-topbar__left">
                <button class="admin-menu-toggle" id="menuToggle" aria-label="Menú"
                        onclick="document.getElementById('adminSidebar').classList.toggle('open');document.getElementById('sidebarOverlay').style.display=this.closest('.admin-layout').querySelector('.admin-sidebar').classList.contains('open')?'block':'none'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
                </button>
                <span class="admin-topbar__title"><?= e($pageTitle) ?></span>
            </div>
            <div class="admin-topbar__right">
                <?php if ($installWarning): ?>
                <a href="<?= SITE_URL ?>/install.php" target="_blank"
                   class="admin-topbar__btn" style="background:#dc2626;color:white;"
                   title="¡Elimina install.php por seguridad!">⚠ install.php existe</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/" target="_blank" class="admin-topbar__btn admin-topbar__btn--secondary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/></svg>
                    Ver Sitio
                </a>
            </div>
        </header>

        <!-- Contenido de la página -->
        <div class="admin-content">
            <?php $content(); ?>
        </div>

    </main>
</div>

<script src="<?= ASSETS_URL ?>/js/admin.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
<?php } ?>
