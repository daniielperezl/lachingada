<?php
/**
 * La Chingada - Autenticación del Panel Admin
 */
require_once dirname(__DIR__, 2) . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';

startSecureSession();

define('ADMIN_URL',  SITE_URL . '/admin');
define('MAX_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);

/**
 * Verificar si el usuario está autenticado, redirigir al login si no
 */
function requireAuth(): void {
    if (empty($_SESSION['admin_id'])) {
        redirect(ADMIN_URL . '/login.php');
    }
    // Verificar timeout de sesión
    if (!empty($_SESSION['admin_last_activity'])) {
        if (time() - $_SESSION['admin_last_activity'] > SESSION_LIFETIME) {
            session_destroy();
            redirect(ADMIN_URL . '/login.php?timeout=1');
        }
    }
    $_SESSION['admin_last_activity'] = time();
}

/**
 * Intentar login con rate limiting por IP
 */
function attemptLogin(string $username, string $password): array {
    $ip = getClientIP();

    // Limpiar intentos viejos
    dbExecute(
        "DELETE FROM " . DB_PREFIX . "login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)",
        [LOCKOUT_MINUTES]
    );

    // Contar intentos recientes de esta IP
    $attempts = dbQueryOne(
        "SELECT COUNT(*) as cnt FROM " . DB_PREFIX . "login_attempts WHERE ip = ?",
        [$ip]
    );

    if ((int)($attempts['cnt'] ?? 0) >= MAX_ATTEMPTS) {
        return ['success' => false, 'message' => "Demasiados intentos. Espera " . LOCKOUT_MINUTES . " minutos."];
    }

    // Buscar usuario
    $user = dbQueryOne(
        "SELECT * FROM " . DB_PREFIX . "admin_users WHERE username = ? LIMIT 1",
        [$username]
    );

    if (!$user || !password_verify($password, $user['password'])) {
        // Registrar intento fallido
        dbExecute("INSERT INTO " . DB_PREFIX . "login_attempts (ip) VALUES (?)", [$ip]);
        return ['success' => false, 'message' => 'Usuario o contraseña incorrectos.'];
    }

    // Login exitoso: limpiar intentos, regenerar sesión
    dbExecute("DELETE FROM " . DB_PREFIX . "login_attempts WHERE ip = ?", [$ip]);
    session_regenerate_id(true);

    $_SESSION['admin_id']            = $user['id'];
    $_SESSION['admin_username']      = $user['username'];
    $_SESSION['admin_email']         = $user['email'];
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['must_change_password']= (bool)$user['must_change_password'];

    // Actualizar último login
    dbExecute("UPDATE " . DB_PREFIX . "admin_users SET last_login = NOW() WHERE id = ?", [$user['id']]);

    return ['success' => true, 'must_change' => (bool)$user['must_change_password']];
}

/**
 * Generar o retornar CSRF token para admin
 */
function adminCsrfToken(): string {
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

/**
 * Verificar CSRF token en formularios POST del admin
 */
function adminVerifyCsrf(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['admin_csrf'] ?? '', $token);
}

/**
 * Obtener datos del usuario actual
 */
function currentAdmin(): array {
    return [
        'id'       => $_SESSION['admin_id']       ?? 0,
        'username' => $_SESSION['admin_username']  ?? '',
        'email'    => $_SESSION['admin_email']     ?? '',
    ];
}
