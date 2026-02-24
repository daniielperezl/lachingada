<?php
/**
 * La Chingada - Login del Panel Admin
 */
require_once __DIR__ . '/includes/auth.php';

// Si ya está logueado, redirigir al dashboard
if (!empty($_SESSION['admin_id'])) {
    redirect(ADMIN_URL . '/');
}

$error   = '';
$timeout = !empty($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) {
        $error = 'Por favor ingresa tu usuario y contraseña.';
    } else {
        $result = attemptLogin($username, $password);
        if ($result['success']) {
            redirect(ADMIN_URL . '/');
        } else {
            $error = $result['message'];
        }
    }
}

$logoUrl  = getSetting('logo', '') ? uploadUrl(getSetting('logo')) : ASSETS_URL . '/images/logo.svg';
$siteName = getSetting('site_name', 'La Chingada');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?= e($siteName) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin.css?v=<?= APP_VERSION ?>">
</head>
<body class="admin-login-page">

<div class="login-card">
    <div class="login-card__brand">
        <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>" class="login-card__logo">
        <h1><?= e($siteName) ?></h1>
        <p>Panel de Administración</p>
    </div>

    <?php if ($timeout): ?>
    <div class="login-error" style="margin-bottom:1rem;">
        Tu sesión expiró por inactividad. Por favor inicia sesión nuevamente.
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="login-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form class="login-form" method="POST" action="" autocomplete="off">
        <div class="form-group">
            <label for="username">Usuario</label>
            <input type="text" id="username" name="username"
                   value="<?= attr($_POST['username'] ?? '') ?>"
                   placeholder="admin" required autocomplete="username" autofocus>
        </div>
        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password"
                   placeholder="••••••••" required autocomplete="current-password">
        </div>
        <button type="submit" class="login-btn">Ingresar al Panel</button>
    </form>

    <p style="text-align:center;margin-top:1.5rem;font-size:0.8rem;color:#9ca3af;">
        <a href="<?= SITE_URL ?>/" style="color:#C0392B;">← Volver al sitio</a>
    </p>
</div>

</body>
</html>
