<?php
/**
 * La Chingada - Header Global (Navbar)
 * Se incluye en todas las páginas públicas
 */

$currentPage   = currentPage();
$siteName      = getSetting('site_name', 'La Chingada');
$logoPath      = getSetting('logo', '');
$logoUrl       = $logoPath ? uploadUrl($logoPath) : ASSETS_URL . '/images/logo.svg';
$whatsappNum   = getSetting('whatsapp_number', '573001234567');
$whatsappMsg   = getSetting('whatsapp_message', '¡Hola! Me gustaría hacer una reserva en La Chingada.');
$primaryColor  = getSetting('color_primary', '#C0392B');
$secondaryColor= getSetting('color_secondary', '#E67E22');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php renderSeoHead($currentPage); ?>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;900&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- CSS Principal -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/main.css?v=<?= APP_VERSION ?>">

    <!-- Alpine.js (sin dependencias de Node) -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Favicon -->
    <?php $favicon = getSetting('favicon', ''); ?>
    <?php if ($favicon): ?>
    <link rel="icon" type="image/x-icon" href="<?= uploadUrl($favicon) ?>">
    <?php else: ?>
    <link rel="icon" type="image/svg+xml" href="<?= ASSETS_URL ?>/images/favicon.svg">
    <?php endif; ?>

    <!-- Variables CSS dinámicas desde admin -->
    <style>
        :root {
            --color-primary: <?= e($primaryColor) ?>;
            --color-secondary: <?= e($secondaryColor) ?>;
        }
    </style>
</head>
<body class="page-<?= e($currentPage) ?>">

<?php if (isMaintenanceMode() && $currentPage !== 'admin'): ?>
<!-- MODO MANTENIMIENTO -->
<div class="maintenance-overlay">
    <div class="maintenance-content">
        <div class="maintenance-icon">🌮</div>
        <h1><?= e(getSetting('maintenance_title', 'Volvemos Pronto')) ?></h1>
        <p><?= e(getSetting('maintenance_message', 'Estamos preparando algo delicioso para ti. ¡Vuelve pronto!')) ?></p>
    </div>
</div>
<?php return; endif; ?>

<!-- ========================================
     NAVBAR STICKY
     ======================================== -->
<nav class="navbar" id="navbar" x-data="{ open: false, scrolled: false }"
     @scroll.window="scrolled = window.scrollY > 50"
     :class="{ 'navbar--scrolled': scrolled, 'navbar--open': open }">
    <div class="navbar__container">

        <!-- Logo -->
        <a href="<?= SITE_URL ?>/" class="navbar__logo" aria-label="<?= e($siteName) ?>">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>" height="55">
        </a>

        <!-- Menú desktop -->
        <ul class="navbar__menu" role="navigation">
            <li><a href="<?= SITE_URL ?>/" class="<?= $currentPage === 'home' ? 'active' : '' ?>">Inicio</a></li>
            <li><a href="<?= SITE_URL ?>/menu" class="<?= $currentPage === 'menu' ? 'active' : '' ?>">Menú</a></li>
            <li><a href="<?= SITE_URL ?>/reservas" class="<?= $currentPage === 'reservas' ? 'active' : '' ?>">Reservas</a></li>
            <li><a href="<?= SITE_URL ?>/contacto" class="<?= $currentPage === 'contacto' ? 'active' : '' ?>">Contacto</a></li>
        </ul>

        <!-- CTA + Hamburger -->
        <div class="navbar__actions">
            <a href="<?= SITE_URL ?>/reservas" class="btn btn--primary navbar__cta">Reservar Mesa</a>
            <button class="navbar__hamburger" @click="open = !open" :aria-expanded="open.toString()" aria-label="Menú">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Menú móvil -->
    <div class="navbar__mobile" x-show="open" x-transition>
        <ul role="navigation">
            <li><a href="<?= SITE_URL ?>/" @click="open=false">Inicio</a></li>
            <li><a href="<?= SITE_URL ?>/menu" @click="open=false">Menú</a></li>
            <li><a href="<?= SITE_URL ?>/reservas" @click="open=false">Reservas</a></li>
            <li><a href="<?= SITE_URL ?>/contacto" @click="open=false">Contacto</a></li>
            <li><a href="<?= SITE_URL ?>/reservas" class="btn btn--primary" style="margin-top:10px">Reservar Mesa</a></li>
        </ul>
    </div>
</nav>
<!-- FIN NAVBAR -->
