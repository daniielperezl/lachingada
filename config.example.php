<?php
/**
 * La Chingada - Restaurante Mexicano
 * Plantilla de configuración - copiar como config.php y ajustar valores
 * Este archivo es generado automáticamente por el instalador (install.php)
 */

// -------------------------------------------------------
// BASE DE DATOS
// -------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'nombre_base_datos');
define('DB_USER', 'usuario_bd');
define('DB_PASS', 'contraseña_bd');
define('DB_PREFIX', 'lc_');
define('DB_CHARSET', 'utf8mb4');

// -------------------------------------------------------
// SITIO
// -------------------------------------------------------
define('SITE_URL', 'https://tudominio.com');   // Sin slash final
define('SITE_NAME', 'La Chingada');
define('SITE_PATH', __DIR__);                   // Ruta absoluta raíz

// -------------------------------------------------------
// RUTAS DE ARCHIVOS
// -------------------------------------------------------
define('UPLOADS_PATH', SITE_PATH . '/uploads');
define('UPLOADS_URL', SITE_URL . '/uploads');
define('ASSETS_URL', SITE_URL . '/assets');

// -------------------------------------------------------
// SEGURIDAD
// -------------------------------------------------------
define('APP_KEY', 'cambiar_por_clave_aleatoria_32_chars');  // Clave secreta
define('SESSION_LIFETIME', 3600);                            // Segundos

// -------------------------------------------------------
// EMAIL
// -------------------------------------------------------
define('MAIL_FROM', 'noreply@tudominio.com');
define('MAIL_FROM_NAME', 'La Chingada Restaurante');

// -------------------------------------------------------
// ESTADO DE INSTALACIÓN
// -------------------------------------------------------
define('APP_INSTALLED', true);
define('APP_VERSION', '1.0.0');
