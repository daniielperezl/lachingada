<?php
/**
 * La Chingada - Funciones Helper Globales
 * Utilidades para todo el sitio: seguridad, imágenes, email, etc.
 */

// -------------------------------------------------------
// SEGURIDAD Y CSRF
// -------------------------------------------------------

/**
 * Iniciar sesión PHP de forma segura
 */
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
        session_start();
    }
}

/**
 * Generar o retornar token CSRF
 */
function csrfToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF en peticiones POST
 */
function verifyCsrf(): bool {
    startSecureSession();
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Sanitizar string para salida HTML
 */
function e(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitizar para uso en atributos HTML
 */
function attr(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Limpiar input de texto (sin tags HTML)
 */
function sanitizeText(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Validar y sanitizar email
 */
function sanitizeEmail(string $email): string|false {
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

// -------------------------------------------------------
// CONFIGURACIÓN DEL SITIO
// -------------------------------------------------------

/**
 * Obtener un valor de configuración del sitio desde la BD
 */
function getSetting(string $key, string $default = ''): string {
    static $settings = null;
    if ($settings === null) {
        try {
            $rows = dbQuery("SELECT `key`, `value` FROM " . DB_PREFIX . "settings");
            $settings = array_column($rows, 'value', 'key');
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings[$key] ?? $default;
}

/**
 * Actualizar un valor de configuración
 */
function setSetting(string $key, string $value): void {
    dbExecute(
        "INSERT INTO " . DB_PREFIX . "settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        [$key, $value]
    );
}

/**
 * Obtener múltiples settings a la vez
 */
function getSettings(array $keys): array {
    $result = [];
    foreach ($keys as $key) {
        $result[$key] = getSetting($key);
    }
    return $result;
}

// -------------------------------------------------------
// IMÁGENES Y UPLOADS
// -------------------------------------------------------

/**
 * Subir imagen con validación y optimización vía GD
 * Retorna el nombre del archivo guardado o false en error
 */
function uploadImage(array $file, string $subfolder = '', int $maxWidth = 1920): string|false {
    // Tipos MIME permitidos
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    // Validar errores de upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Validar tamaño
    if ($file['size'] > $maxSize) {
        return false;
    }

    // Validar tipo MIME real (no solo extensión)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes)) {
        return false;
    }

    // Generar nombre aleatorio seguro
    $ext = match($mimeType) {
        'image/jpeg', 'image/jpg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default      => 'jpg'
    };

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;

    // Preparar directorio destino
    $uploadDir = UPLOADS_PATH . ($subfolder ? '/' . trim($subfolder, '/') : '');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $destPath = $uploadDir . '/' . $filename;

    // Intentar optimizar con GD si está disponible
    if (extension_loaded('gd')) {
        $optimized = optimizeImageGD($file['tmp_name'], $destPath, $mimeType, $maxWidth);
        if (!$optimized) {
            // Fallback: mover sin optimizar
            move_uploaded_file($file['tmp_name'], $destPath);
        }
    } else {
        move_uploaded_file($file['tmp_name'], $destPath);
    }

    // Retornar ruta relativa desde /uploads/
    return ($subfolder ? $subfolder . '/' : '') . $filename;
}

/**
 * Optimizar imagen usando GD Library
 */
function optimizeImageGD(string $source, string $dest, string $mimeType, int $maxWidth): bool {
    try {
        // Crear imagen desde fuente
        $srcImage = match($mimeType) {
            'image/jpeg', 'image/jpg' => imagecreatefromjpeg($source),
            'image/png'  => imagecreatefrompng($source),
            'image/gif'  => imagecreatefromgif($source),
            'image/webp' => imagecreatefromwebp($source),
            default      => false
        };

        if (!$srcImage) return false;

        $origWidth  = imagesx($srcImage);
        $origHeight = imagesy($srcImage);

        // Redimensionar si es más ancha que maxWidth
        if ($origWidth > $maxWidth) {
            $ratio     = $maxWidth / $origWidth;
            $newWidth  = $maxWidth;
            $newHeight = (int)($origHeight * $ratio);
        } else {
            $newWidth  = $origWidth;
            $newHeight = $origHeight;
        }

        $destImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preservar transparencia para PNG
        if ($mimeType === 'image/png') {
            imagealphablending($destImage, false);
            imagesavealpha($destImage, true);
        }

        imagecopyresampled($destImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        // Guardar imagen optimizada
        $ext = pathinfo($dest, PATHINFO_EXTENSION);
        $result = match($ext) {
            'jpg', 'jpeg' => imagejpeg($destImage, $dest, 85),
            'png'         => imagepng($destImage, $dest, 7),
            'gif'         => imagegif($destImage, $dest),
            'webp'        => imagewebp($destImage, $dest, 85),
            default       => imagejpeg($destImage, $dest, 85)
        };

        imagedestroy($srcImage);
        imagedestroy($destImage);

        return $result;
    } catch (Exception $e) {
        error_log('Error GD: ' . $e->getMessage());
        return false;
    }
}

/**
 * Obtener URL completa de una imagen subida
 */
function uploadUrl(string $path): string {
    if (empty($path)) return ASSETS_URL . '/images/placeholder.svg';
    if (str_starts_with($path, 'http')) return $path;
    return UPLOADS_URL . '/' . ltrim($path, '/');
}

/**
 * Eliminar imagen del servidor
 */
function deleteImage(string $path): bool {
    if (empty($path)) return false;
    $fullPath = UPLOADS_PATH . '/' . ltrim($path, '/');
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

// -------------------------------------------------------
// EMAIL
// -------------------------------------------------------

/**
 * Enviar email con template HTML
 * Usa PHPMailer si está disponible, sino mail() nativo
 */
function sendEmail(string $to, string $subject, string $htmlBody, string $toName = ''): bool {
    // Intentar con PHPMailer si existe
    $phpmailerPath = SITE_PATH . '/vendor/phpmailer/PHPMailer.php';
    if (file_exists($phpmailerPath)) {
        return sendEmailPHPMailer($to, $toName, $subject, $htmlBody);
    }

    // Fallback: mail() nativo
    return sendEmailNative($to, $subject, $htmlBody);
}

/**
 * Enviar email con mail() nativo
 */
function sendEmailNative(string $to, string $subject, string $htmlBody): bool {
    $fromEmail = getSetting('mail_from', MAIL_FROM);
    $fromName  = getSetting('site_name', MAIL_FROM_NAME);

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . mb_encode_mimeheader($fromName) . " <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    return mail($to, mb_encode_mimeheader($subject), $htmlBody, $headers);
}

/**
 * Obtener template de email envuelto en HTML base
 */
function emailTemplate(string $title, string $content): string {
    $siteName = getSetting('site_name', 'La Chingada');
    $siteUrl  = defined('SITE_URL') ? SITE_URL : '';
    $year     = date('Y');

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: #C0392B; padding: 30px; text-align: center; }
        .header h1 { color: #FAF0E6; margin: 0; font-size: 28px; }
        .header p { color: rgba(250,240,230,0.8); margin: 5px 0 0; }
        .body { padding: 40px 30px; color: #333; line-height: 1.6; }
        .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px 30px; text-align: center; color: #888; font-size: 13px; }
        .btn { display: inline-block; background: #C0392B; color: #fff !important; padding: 12px 30px; border-radius: 4px; text-decoration: none; font-weight: bold; margin-top: 20px; }
        .info-box { background: #FAF0E6; border-left: 4px solid #C0392B; padding: 15px 20px; margin: 20px 0; border-radius: 0 4px 4px 0; }
        .info-box p { margin: 5px 0; }
        h2 { color: #C0392B; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌮 {$siteName}</h1>
            <p>Auténtica Cocina Mexicana · Cartagena, Colombia</p>
        </div>
        <div class="body">
            {$content}
        </div>
        <div class="footer">
            <p>&copy; {$year} {$siteName}. Todos los derechos reservados.</p>
            <p>Cartagena de Indias, Colombia</p>
        </div>
    </div>
</body>
</html>
HTML;
}

// -------------------------------------------------------
// UTILIDADES GENERALES
// -------------------------------------------------------

/**
 * Formatear precio en pesos colombianos
 */
function formatPrice(float $amount): string {
    return '$' . number_format($amount, 0, ',', '.');
}

/**
 * Obtener IP del cliente
 */
function getClientIP(): string {
    $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

/**
 * Redirigir a una URL
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Generar slug URL-friendly desde texto
 */
function slugify(string $text): string {
    $text = mb_strtolower($text, 'UTF-8');
    $text = str_replace(['á','é','í','ó','ú','ñ','ü'], ['a','e','i','o','u','n','u'], $text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', trim($text));
    return $text;
}

/**
 * Retornar JSON con respuesta estándar para AJAX
 */
function jsonResponse(bool $success, string $message = '', mixed $data = null): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

/**
 * Verificar si la petición es AJAX
 */
function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Obtener el nombre de la página actual
 */
function currentPage(): string {
    $script = basename($_SERVER['SCRIPT_NAME'], '.php');
    return $script === 'index' ? 'home' : $script;
}

/**
 * Verificar si el sitio está en modo mantenimiento
 */
function isMaintenanceMode(): bool {
    return getSetting('maintenance_mode', '0') === '1';
}

/**
 * Truncar texto a cierto número de caracteres
 */
function truncate(string $text, int $length = 150): string {
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Número de WhatsApp formateado para link
 */
function whatsappLink(string $message = ''): string {
    $number  = getSetting('whatsapp_number', '573001234567');
    $number  = preg_replace('/[^0-9]/', '', $number);
    $default = getSetting('whatsapp_message', '¡Hola! Me gustaría hacer una reserva en La Chingada.');
    $msg     = !empty($message) ? $message : $default;
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($msg);
}
