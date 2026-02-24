<?php
/**
 * La Chingada - Auto-Instalador
 * Wizard de instalación paso a paso para cPanel / hosting compartido
 */

// Evitar acceso si ya está instalado
if (file_exists(__DIR__ . '/config.php')) {
    $cfg = include __DIR__ . '/config.php';
    if (defined('APP_INSTALLED') && APP_INSTALLED) {
        header('Location: /admin/');
        exit;
    }
}

session_start();

// ──────────────────────────────────────────────────────────
// ACCIÓN AJAX: Probar conexión BD
// ──────────────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'test_db' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $host   = trim($_POST['db_host']   ?? 'localhost');
    $name   = trim($_POST['db_name']   ?? '');
    $user   = trim($_POST['db_user']   ?? '');
    $pass   = trim($_POST['db_pass']   ?? '');
    try {
        $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        echo json_encode(['success' => true, 'message' => '✓ Conexión exitosa con la base de datos.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// ──────────────────────────────────────────────────────────
// ACCIÓN: Eliminar instalador
// ──────────────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'delete_installer') {
    if (file_exists(__DIR__ . '/install.php')) {
        @unlink(__FILE__);
        echo json_encode(['success' => true, 'message' => 'Instalador eliminado correctamente.']);
    }
    exit;
}

// ──────────────────────────────────────────────────────────
// LÓGICA DEL WIZARD
// ──────────────────────────────────────────────────────────
$step   = (int)($_POST['step'] ?? $_GET['step'] ?? 1);
$errors = [];
$data   = $_SESSION['install_data'] ?? [];

// Guardar datos de pasos anteriores en sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step > 1) {
    $_SESSION['install_data'] = array_merge($data, $_POST);
    $data = $_SESSION['install_data'];
}

// Procesamiento de cada paso
$stepResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($step) {
        // Paso 1 → Verificación de requisitos (solo avanzar)
        case 1:
            $checks = checkRequirements();
            $allOk  = !in_array(false, array_column($checks, 'ok'));
            if (!$allOk) {
                $errors[] = 'Debes cumplir todos los requisitos antes de continuar.';
            } else {
                header('Location: ?step=2'); exit;
            }
            break;

        // Paso 2 → Configuración BD
        case 2:
            $dbHost   = trim($_POST['db_host']   ?? 'localhost');
            $dbName   = trim($_POST['db_name']   ?? '');
            $dbUser   = trim($_POST['db_user']   ?? '');
            $dbPass   = trim($_POST['db_pass']   ?? '');
            $dbPrefix = preg_replace('/[^a-z0-9_]/i', '', trim($_POST['db_prefix'] ?? 'lc_'));

            if (!$dbName || !$dbUser) { $errors[] = 'Nombre de BD y usuario son requeridos.'; break; }

            // Probar conexión
            try {
                new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
                $_SESSION['install_data'] = array_merge($data, compact('dbHost','dbName','dbUser','dbPass','dbPrefix'));
                header('Location: ?step=3'); exit;
            } catch (PDOException $e) {
                $errors[] = 'No se pudo conectar a la BD: ' . $e->getMessage();
            }
            break;

        // Paso 3 → Configuración del sitio
        case 3:
            $siteName  = trim($_POST['site_name']    ?? 'La Chingada');
            $siteUrl   = rtrim(trim($_POST['site_url'] ?? ''), '/');
            $adminEmail= trim($_POST['admin_email']  ?? '');
            $adminPass = trim($_POST['admin_pass']   ?? '');
            $adminPass2= trim($_POST['admin_pass2']  ?? '');

            if (!$siteName)   $errors[] = 'El nombre del sitio es requerido.';
            if (!$siteUrl)    $errors[] = 'La URL del sitio es requerida.';
            if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email de administrador inválido.';
            if (strlen($adminPass) < 8) $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
            if ($adminPass !== $adminPass2) $errors[] = 'Las contraseñas no coinciden.';

            if (!$errors) {
                $_SESSION['install_data'] = array_merge($data, compact('siteName','siteUrl','adminEmail','adminPass'));
                header('Location: ?step=4'); exit;
            }
            break;

        // Paso 4 → Instalación real
        case 4:
            $d = $_SESSION['install_data'] ?? [];
            $installResult = runInstallation($d);
            if ($installResult['success']) {
                $_SESSION['install_data'] = [];
                header('Location: ?step=5'); exit;
            } else {
                $errors = $installResult['errors'];
            }
            break;
    }
}

// ──────────────────────────────────────────────────────────
// FUNCIONES
// ──────────────────────────────────────────────────────────
function checkRequirements(): array {
    $uploadsOk = is_writable(__DIR__ . '/uploads') || @mkdir(__DIR__ . '/uploads', 0755, true);
    return [
        ['label' => 'PHP 7.4 o superior',       'ok' => version_compare(PHP_VERSION, '7.4.0', '>='), 'info' => 'Versión actual: ' . PHP_VERSION],
        ['label' => 'Extensión PDO MySQL',        'ok' => extension_loaded('pdo_mysql'),               'info' => ''],
        ['label' => 'Extensión GD (imágenes)',    'ok' => extension_loaded('gd'),                      'info' => ''],
        ['label' => 'Extensión mbstring',         'ok' => extension_loaded('mbstring'),                'info' => ''],
        ['label' => 'Extensión OpenSSL',          'ok' => extension_loaded('openssl'),                 'info' => ''],
        ['label' => 'Carpeta /uploads/ escribible','ok' => $uploadsOk,                                'info' => ''],
    ];
}

function runInstallation(array $d): array {
    $errors = [];
    $log    = [];

    try {
        $prefix = $d['dbPrefix'] ?? 'lc_';
        $pdo    = new PDO(
            "mysql:host={$d['dbHost']};dbname={$d['dbName']};charset=utf8mb4",
            $d['dbUser'], $d['dbPass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $log[] = '✓ Conexión a base de datos establecida.';

        // Crear tablas
        createTables($pdo, $prefix);
        $log[] = '✓ Tablas creadas correctamente.';

        // Insertar datos de ejemplo
        insertSampleData($pdo, $prefix, $d);
        $log[] = '✓ Datos de ejemplo insertados.';

        // Crear usuario admin
        $hash = password_hash($d['adminPass'], PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("INSERT INTO {$prefix}admin_users (username, password, email, must_change_password) VALUES (?, ?, ?, 0)")
            ->execute(['admin', $hash, $d['adminEmail']]);
        $log[] = '✓ Usuario administrador creado.';

        // Generar config.php
        $appKey  = bin2hex(random_bytes(32));
        $siteUrl = rtrim($d['siteUrl'] ?? 'http://localhost', '/');
        $config  = generateConfig($d['dbHost'], $d['dbName'], $d['dbUser'], $d['dbPass'], $prefix, $siteUrl, $appKey, $d['siteName']);
        file_put_contents(__DIR__ . '/config.php', $config);
        $log[] = '✓ Archivo config.php generado.';

        // Crear .htaccess para uploads
        $uploadsHtaccess = "Options -Indexes\n<Files *.php>\n    Order Allow,Deny\n    Deny from all\n</Files>\n";
        file_put_contents(__DIR__ . '/uploads/.htaccess', $uploadsHtaccess);
        $log[] = '✓ Protección /uploads/ configurada.';

        $_SESSION['install_log'] = $log;
        return ['success' => true, 'errors' => []];

    } catch (Exception $e) {
        $errors[] = 'Error durante la instalación: ' . $e->getMessage();
        return ['success' => false, 'errors' => $errors];
    }
}

function createTables(PDO $pdo, string $p): void {
    $sql = "
    CREATE TABLE IF NOT EXISTS `{$p}settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `key` VARCHAR(100) NOT NULL,
        `value` MEDIUMTEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uq_key` (`key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}page_sections` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `page` VARCHAR(50) NOT NULL,
        `section` VARCHAR(100) NOT NULL,
        `field` VARCHAR(100) NOT NULL,
        `value` MEDIUMTEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uq_page_section_field` (`page`,`section`,`field`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}menu_categories` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `icon` VARCHAR(50) DEFAULT '🍽️',
        `sort_order` INT DEFAULT 0,
        `active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}menu_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `category_id` INT DEFAULT NULL,
        `name` VARCHAR(200) NOT NULL,
        `description_short` TEXT,
        `description_long` TEXT,
        `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
        `price_original` DECIMAL(12,2) DEFAULT NULL,
        `image` VARCHAR(255) DEFAULT NULL,
        `badges` VARCHAR(255) DEFAULT NULL,
        `active` TINYINT(1) DEFAULT 1,
        `featured` TINYINT(1) DEFAULT 0,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_category` (`category_id`),
        KEY `idx_featured` (`featured`),
        KEY `idx_active` (`active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}reservations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(200) NOT NULL,
        `email` VARCHAR(200) NOT NULL,
        `phone` VARCHAR(50) NOT NULL,
        `date` DATE NOT NULL,
        `time` TIME NOT NULL,
        `guests` INT NOT NULL DEFAULT 2,
        `occasion` VARCHAR(100) DEFAULT NULL,
        `comments` TEXT DEFAULT NULL,
        `status` ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `idx_date` (`date`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}reservation_slots` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `time` TIME NOT NULL,
        `capacity` INT DEFAULT 20,
        `active` TINYINT(1) DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}closed_days` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `date` DATE NOT NULL,
        `reason` VARCHAR(200) DEFAULT NULL,
        UNIQUE KEY `uq_date` (`date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}gallery` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `image` VARCHAR(255) NOT NULL,
        `title` VARCHAR(200) DEFAULT NULL,
        `album` VARCHAR(100) DEFAULT 'general',
        `sort_order` INT DEFAULT 0,
        `active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}testimonials` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(200) NOT NULL,
        `text` TEXT NOT NULL,
        `rating` INT DEFAULT 5,
        `source` VARCHAR(50) DEFAULT 'google',
        `active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}seo_pages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `page` VARCHAR(50) NOT NULL,
        `title` VARCHAR(200) DEFAULT NULL,
        `description` TEXT DEFAULT NULL,
        `keywords` TEXT DEFAULT NULL,
        `og_title` VARCHAR(200) DEFAULT NULL,
        `og_description` TEXT DEFAULT NULL,
        `og_image` VARCHAR(255) DEFAULT NULL,
        `twitter_title` VARCHAR(200) DEFAULT NULL,
        `twitter_description` TEXT DEFAULT NULL,
        `canonical` VARCHAR(255) DEFAULT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uq_page` (`page`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `email` VARCHAR(200) DEFAULT NULL,
        `must_change_password` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `last_login` TIMESTAMP NULL DEFAULT NULL,
        UNIQUE KEY `uq_username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS `{$p}login_attempts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ip` VARCHAR(45) NOT NULL,
        `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_ip_time` (`ip`,`attempted_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    foreach (explode(';', $sql) as $query) {
        $query = trim($query);
        if ($query) $pdo->exec($query);
    }
}

function insertSampleData(PDO $pdo, string $p, array $d): void {
    $siteName = htmlspecialchars($d['siteName'] ?? 'La Chingada', ENT_QUOTES);
    $siteUrl  = $d['siteUrl'] ?? '';

    // ── Configuración general ──
    $settings = [
        'site_name'        => $siteName,
        'slogan'           => 'Auténtica Cocina Mexicana',
        'site_description' => 'Sabores auténticos de México en el corazón de Cartagena de Indias, Colombia. Tacos, enchiladas, moles y mucho más preparados con amor y tradición.',
        'site_url'         => $siteUrl,
        'address'          => 'Calle de la Factoría #36-57, El Centro, Cartagena de Indias, Bolívar',
        'phone'            => '+57 315 890 2345',
        'contact_email'    => $d['adminEmail'] ?? 'info@lachingada.co',
        'mail_from'        => $d['adminEmail'] ?? 'noreply@lachingada.co',
        'whatsapp_number'  => '573158902345',
        'whatsapp_message' => '¡Hola! Me gustaría hacer una reserva en La Chingada 🌮',
        'schedule'         => 'Lunes a Jueves: 12pm - 10pm | Viernes y Sábado: 12pm - 11pm | Domingo: 12pm - 9pm',
        'schema_hours'     => 'Mo-Th 12:00-22:00, Fr-Sa 12:00-23:00, Su 12:00-21:00',
        'social_instagram' => 'https://instagram.com/lachingadacartagena',
        'social_facebook'  => 'https://facebook.com/lachingadacartagena',
        'social_tiktok'    => 'https://tiktok.com/@lachingadacartagena',
        'maps_embed_url'   => 'https://maps.google.com/maps?q=Cartagena+de+Indias+Colombia&output=embed',
        'latitude'         => '10.3910',
        'longitude'        => '-75.4794',
        'color_primary'    => '#C0392B',
        'color_secondary'  => '#E67E22',
        'currency'         => 'COP',
        'price_range'      => '$$',
        'cuisine_type'     => 'Mexican',
        'maintenance_mode' => '0',
        'ga4_id'           => '',
        'gtm_id'           => '',
        'meta_pixel_id'    => '',
        'tiktok_pixel_id'  => '',
        'gsc_verification' => '',
        'custom_head_code' => '',
        'custom_body_code' => '',
    ];

    $stmtSetting = $pdo->prepare("INSERT INTO {$p}settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
    foreach ($settings as $key => $value) {
        $stmtSetting->execute([$key, $value]);
    }

    // ── Categorías del menú ──
    $categories = [
        ['Antojitos',     '🌮', 1],
        ['Platos Fuertes','🍖', 2],
        ['Del Mar',       '🦐', 3],
        ['Postres',       '🍮', 4],
        ['Bebidas',       '🍹', 5],
    ];
    $stmtCat = $pdo->prepare("INSERT INTO {$p}menu_categories (name, icon, sort_order) VALUES (?, ?, ?)");
    foreach ($categories as $cat) $stmtCat->execute($cat);

    // Obtener IDs de categorías
    $catIds = [];
    foreach ($pdo->query("SELECT id, name FROM {$p}menu_categories")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $catIds[$row['name']] = $row['id'];
    }

    // ── Platos del menú ──
    $items = [
        // Antojitos
        [$catIds['Antojitos'], 'Tacos al Pastor', 'Tortilla de maíz con carne adobada, piña y cilantro', 'Tres tacos de maíz artesanal con cerdo marinado en achiote y chiles, cocinado en trompo vertical. Servidos con piña, cebolla morada, cilantro y salsa verde o roja. Una explosión de sabor mexicano auténtico.', 18000, null, 'assets/images/food/tacos-pastor.svg', '["popular","spicy"]', 1, 1, 1],
        [$catIds['Antojitos'], 'Guacamole Artesanal', 'Aguacate Hass con jitomate, cebolla, cilantro y chile serrano', 'Preparado en el momento en molcajete de piedra volcánica. Aguacate Hass maduro mezclado con jitomate, cebolla blanca, cilantro fresco, chile serrano y un toque de limón. Acompañado de totopos de maíz artesanales.', 25000, null, 'assets/images/food/guacamole.svg', '["popular","vegetariano","sin-gluten"]', 1, 1, 2],
        [$catIds['Antojitos'], 'Quesadilla de Flor de Calabaza', 'Tortilla de maíz, flor de calabaza, epazote y queso Oaxaca', 'Quesadilla dorada de maíz rellena de flor de calabaza salteada con epazote y queso Oaxaca derretido. Servida con crema y guacamole. Receta tradicional de la Ciudad de México.', 22000, null, 'assets/images/food/quesadilla.svg', '["vegetariano","new"]', 1, 0, 3],
        [$catIds['Antojitos'], 'Queso Fundido', 'Queso manchego fundido con chorizo y rajas de chile poblano', 'Skillet de hierro fundido con queso manchego y Chihuahua derretidos, chorizo de cerdo artesanal y rajas de chile poblano asado. Ideal para compartir con totopos o tortillas de harina.', 28000, null, 'assets/images/food/queso-fundido.svg', '["popular"]', 1, 0, 4],
        // Platos Fuertes
        [$catIds['Platos Fuertes'], 'Mole Negro con Pollo', 'Pollo en salsa de mole negro oaxaqueño con más de 30 ingredientes', 'Muslo y contramuslo de pollo cocinados en el auténtico mole negro de Oaxaca, preparado con más de 30 ingredientes entre chiles secos, chocolate oscuro, especias y hierbas. Servido con arroz rojo y frijoles negros.', 38000, null, 'assets/images/food/mole-negro.svg', '["popular","sin-gluten"]', 1, 1, 1],
        [$catIds['Platos Fuertes'], 'Chiles en Nogada', 'Chile poblano relleno de picadillo, cubierto con nogada y granada', 'Chile poblano asado y pelado, relleno de picadillo de cerdo y res con frutas secas, especias y almendras. Bañado en nogada de nuez de Castilla, granada roja y perejil. El plato más patriótico de México.', 45000, null, 'assets/images/food/chiles-nogada.svg', '["new","sin-gluten"]', 1, 1, 2],
        [$catIds['Platos Fuertes'], 'Enchiladas Verdes', 'Tortillas bañadas en salsa verde, pollo deshebrado y crema', 'Tres enchiladas de maíz bañadas en salsa verde de tomatillo y chile serrano, rellenas de pollo deshebrado jugoso. Cubiertas con queso cotija desmoronado, crema mexicana y cebolla morada. Servidas con arroz.', 28000, 35000, 'assets/images/food/enchiladas.svg', '["popular"]', 1, 1, 3],
        [$catIds['Platos Fuertes'], 'Pozole Rojo', 'Caldo de maíz cacahuazintle con cerdo y chile guajillo', 'Sopa tradicional de maíz cacahuazintle con cerdo en caldo de chile guajillo y ancho. Servida con tostadas, lechuga, rábanos, orégano, cebolla y limón. Reconfortante y profundamente sabrosa.', 32000, null, 'assets/images/food/pozole.svg', '["sin-gluten"]', 1, 0, 4],
        // Del Mar
        [$catIds['Del Mar'], 'Ceviche Estilo Veracruz', 'Camarón y pulpo en jugo de limón, tomate, cebolla y cilantro', 'Mezcla de camarón tigre y pulpo cocidos en limón fresco con tomate, cebolla morada, chile serrano y cilantro. Estilo Veracruz con aceitunas, alcaparras y un toque de orégano. Fresco y delicioso.', 35000, null, 'assets/images/food/ceviche.svg', '["popular","sin-gluten","new"]', 1, 1, 1],
        [$catIds['Del Mar'], 'Tacos de Camarón', 'Tortilla de maíz, camarones a la diabla y pico de gallo', 'Tres tacos de maíz con camarones salteados en salsa a la diabla (chile de árbol y ajo), repollo morado, pico de gallo fresco, aguacate y mayonesa de chipotle. Sabor costero mexicano.', 32000, null, 'assets/images/food/tacos-camaron.svg', '["spicy","popular"]', 1, 0, 2],
        // Postres
        [$catIds['Postres'], 'Tres Leches', 'Bizcocho empapado en tres leches con crema y fresa', 'Suave bizcocho artesanal bañado en mezcla de leche condensada, leche evaporada y crema de leche. Cubierto con crema batida y decorado con fresas frescas y un toque de canela. El postre mexicano por excelencia.', 18000, null, 'assets/images/food/tres-leches.svg', '["popular","vegetariano"]', 1, 1, 1],
        [$catIds['Postres'], 'Churros con Chocolate', 'Churros artesanales con azúcar, canela y chocolate caliente', 'Churros recién fritos espolvoreados con azúcar y canela, servidos con una taza de chocolate negro caliente para dipping. Crujientes por fuera, suaves por dentro. Irresistibles.', 15000, null, 'assets/images/food/churros.svg', '["popular","vegetariano"]', 1, 0, 2],
        // Bebidas
        [$catIds['Bebidas'], 'Margarita Clásica', 'Tequila, triple sec, jugo de limón y sal', 'La reina de los cócteles mexicanos. Tequila blanco 100% agave, triple sec, jugo de limón natural y un borde de sal gruesa. También disponible en versión fresa, mango o tamarindo.', 28000, null, 'assets/images/food/margarita.svg', '["popular"]', 1, 1, 1],
        [$catIds['Bebidas'], 'Agua de Jamaica', 'Infusión de flores de hibisco con azúcar y limón', 'Refrescante infusión de flor de hibisco con azúcar de caña y un toque de limón. Una de las aguas frescas más tradicionales de México, perfecta para acompañar cualquier plato.', 9000, null, 'assets/images/food/agua-jamaica.svg', '["vegetariano","sin-gluten"]', 1, 0, 2],
        [$catIds['Bebidas'], 'Michelada Mexicana', 'Cerveza con chile, limón, salsa y clamato', 'Cerveza fría mezclada con jugo de limón, salsa inglesa, salsa Tabasco, sal y clamato. Servida en vaso escarchado con sal y chile. La bebida refrescante y picante favorita de México.', 22000, null, 'assets/images/food/michelada.svg', '["spicy","popular"]', 1, 0, 3],
    ];

    $stmtItem = $pdo->prepare("INSERT INTO {$p}menu_items (category_id, name, description_short, description_long, price, price_original, image, badges, active, featured, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($items as $item) $stmtItem->execute($item);

    // ── Testimonios ──
    $testimonios = [
        ['Valentina Rincón', '¡El mejor restaurante mexicano que he visitado fuera de México! El mole negro es absolutamente auténtico y los tacos al pastor son una maravilla. Ya es nuestro lugar favorito en Cartagena.', 5, 'Google'],
        ['Carlos Mendoza', 'Ambiente increíble, servicio impecable y sabores que te transportan directo a México. El ceviche estilo Veracruz es espectacular. Definitivamente volvemos.', 5, 'TripAdvisor'],
        ['María Fernanda López', 'Vine por primera vez la semana pasada y quedé enamorada. Los chiles en nogada son una obra de arte. El personal es muy amable y atento. 100% recomendado.', 5, 'Google'],
        ['Andrés Castellanos', 'Lugar hermoso con decoración muy mexicana y auténtica. La margarita de mango es perfecta y las enchiladas verdes son de otro nivel. Excelente relación precio-calidad.', 4, 'Google'],
        ['Sofía Vargas', 'El guacamole preparado en molcajete es una delicia. La música, el ambiente y la comida crean una experiencia única. Ya somos clientes habituales con mi familia.', 5, 'Facebook'],
    ];
    $stmtTest = $pdo->prepare("INSERT INTO {$p}testimonials (name, text, rating, source, active, sort_order) VALUES (?,?,?,?,1,?)");
    foreach ($testimonios as $i => $t) $stmtTest->execute([$t[0], $t[1], $t[2], $t[3], $i + 1]);

    // ── Franjas horarias de reserva ──
    $slots = ['12:00:00','13:00:00','14:00:00','15:00:00','19:00:00','20:00:00','21:00:00','22:00:00'];
    $stmtSlot = $pdo->prepare("INSERT INTO {$p}reservation_slots (time, capacity, active) VALUES (?, 20, 1)");
    foreach ($slots as $slot) $stmtSlot->execute([$slot]);

    // ── Páginas SEO ──
    $seoPages = [
        ['home',      'La Chingada | Auténtica Cocina Mexicana en Cartagena', 'Restaurante mexicano auténtico en Cartagena de Indias. Tacos al pastor, mole negro, chiles en nogada y más. Reserva tu mesa hoy.', 'restaurante mexicano cartagena, tacos cartagena, comida mexicana colombia'],
        ['menu',      'Menú | La Chingada - Restaurante Mexicano Cartagena',  'Explora nuestra carta de cocina mexicana auténtica: tacos, enchiladas, moles, ceviches, postres y bebidas. Precios en COP.',   'menu restaurante mexicano, tacos cartagena, enchiladas colombia, mole negro'],
        ['reservas',  'Reservas | La Chingada - Restaurante Mexicano',         'Reserva tu mesa en La Chingada, el mejor restaurante mexicano de Cartagena. Fácil, rápido y sin complicaciones.',                   'reservar restaurante mexicano cartagena, mesa restaurante cartagena'],
        ['contacto',  'Contacto | La Chingada - Restaurante Mexicano',         'Contáctanos o visítanos en Cartagena de Indias. Horarios, dirección, teléfono y redes sociales de La Chingada.',                  'contacto restaurante mexicano, direccion la chingada cartagena'],
    ];
    $stmtSeo = $pdo->prepare("INSERT INTO {$p}seo_pages (page, title, description, keywords) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title)");
    foreach ($seoPages as $sp) $stmtSeo->execute($sp);
}

function generateConfig(string $host, string $name, string $user, string $pass, string $prefix, string $url, string $key, string $siteName): string {
    $date = date('Y-m-d H:i:s');
    return <<<PHP
<?php
/**
 * La Chingada - Configuración del Sitio
 * Generado automáticamente por el instalador el {$date}
 * ¡NO COMPARTIR NI SUBIR A REPOSITORIOS PÚBLICOS!
 */

// Base de datos
define('DB_HOST',    '{$host}');
define('DB_NAME',    '{$name}');
define('DB_USER',    '{$user}');
define('DB_PASS',    '{$pass}');
define('DB_PREFIX',  '{$prefix}');
define('DB_CHARSET', 'utf8mb4');

// Sitio
define('SITE_URL',   '{$url}');
define('SITE_NAME',  '{$siteName}');
define('SITE_PATH',  __DIR__);

// Rutas
define('UPLOADS_PATH', SITE_PATH . '/uploads');
define('UPLOADS_URL',  SITE_URL  . '/uploads');
define('ASSETS_URL',   SITE_URL  . '/assets');

// Seguridad
define('APP_KEY',          '{$key}');
define('SESSION_LIFETIME', 7200);

// Email
define('MAIL_FROM',      'noreply@' . parse_url('{$url}', PHP_URL_HOST));
define('MAIL_FROM_NAME', '{$siteName}');

// Estado
define('APP_INSTALLED', true);
define('APP_VERSION',   '1.0.0');
PHP;
}

// ──────────────────────────────────────────────────────────
// RENDERIZAR HTML
// ──────────────────────────────────────────────────────────
$checks    = checkRequirements();
$d         = $data;
$installLog = $_SESSION['install_log'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador - La Chingada</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 2rem 1rem; }
        .installer { width: 100%; max-width: 720px; }
        .installer-brand { text-align: center; margin-bottom: 2rem; color: white; }
        .installer-brand h1 { font-family: 'Playfair Display', serif; font-size: 2rem; color: #FAF0E6; margin-bottom: 0.25rem; }
        .installer-brand p  { color: rgba(255,255,255,0.55); font-size: 0.9rem; }
        .card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.4); }
        .card-header { background: linear-gradient(135deg, #C0392B, #E67E22); padding: 1.5rem 2rem; color: white; }
        .card-header h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 0.25rem; }
        .card-header p  { opacity: 0.85; font-size: 0.875rem; }
        .card-body { padding: 2rem; }
        /* Steps */
        .steps { display: flex; justify-content: space-between; margin-bottom: 2rem; position: relative; }
        .steps::before { content: ''; position: absolute; top: 15px; left: 15px; right: 15px; height: 2px; background: #e5e7eb; z-index: 0; }
        .step-item { display: flex; flex-direction: column; align-items: center; gap: 6px; flex: 1; }
        .step-num { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 700; position: relative; z-index: 1; border: 2px solid #e5e7eb; background: white; color: #9ca3af; }
        .step-item.done   .step-num { background: #16a34a; border-color: #16a34a; color: white; }
        .step-item.active .step-num { background: #C0392B; border-color: #C0392B; color: white; }
        .step-label { font-size: 0.7rem; color: #9ca3af; text-align: center; white-space: nowrap; }
        .step-item.active .step-label { color: #C0392B; font-weight: 600; }
        /* Form elements */
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #374151; margin-bottom: 0.4rem; }
        .form-group input { width: 100%; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 0.9rem; transition: border-color 0.2s; }
        .form-group input:focus { outline: none; border-color: #C0392B; box-shadow: 0 0 0 3px rgba(192,57,43,0.1); }
        .form-hint { font-size: 0.75rem; color: #6b7280; margin-top: 0.25rem; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        @media (max-width: 480px) { .form-grid { grid-template-columns: 1fr; } }
        /* Buttons */
        .btn-primary { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 2rem; background: #C0392B; color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background 0.2s, transform 0.2s; }
        .btn-primary:hover { background: #a93226; transform: translateY(-1px); }
        .btn-secondary { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: #f3f4f6; color: #374151; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: background 0.2s; text-decoration: none; }
        .btn-secondary:hover { background: #e5e7eb; }
        .btn-danger { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: #dc2626; color: white; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: background 0.2s; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-group { display: flex; gap: 0.75rem; align-items: center; margin-top: 1.5rem; flex-wrap: wrap; }
        /* Checks */
        .check-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.875rem 1rem; border-radius: 8px; margin-bottom: 0.5rem; background: #f9fafb; border: 1px solid #e5e7eb; }
        .check-ok   { color: #16a34a; font-size: 1.1rem; }
        .check-fail { color: #dc2626; font-size: 1.1rem; }
        .check-label { flex: 1; font-size: 0.9rem; font-weight: 500; }
        .check-info { font-size: 0.75rem; color: #6b7280; }
        /* Alerts */
        .alert { padding: 0.875rem 1rem; border-radius: 8px; font-size: 0.875rem; margin-bottom: 1rem; border-left: 4px solid; display: flex; align-items: flex-start; gap: 0.5rem; }
        .alert-error   { background: #fef2f2; border-color: #dc2626; color: #dc2626; }
        .alert-success { background: #f0fdf4; border-color: #16a34a; color: #15803d; }
        .alert-warning { background: #fffbeb; border-color: #d97706; color: #b45309; }
        .alert-info    { background: #eff6ff; border-color: #2563eb; color: #1d4ed8; }
        /* Log */
        .install-log { background: #1e1e2e; color: #cdd6f4; border-radius: 8px; padding: 1.25rem; font-family: monospace; font-size: 0.85rem; line-height: 1.8; max-height: 250px; overflow-y: auto; margin: 1rem 0; }
        .install-log .log-ok   { color: #a6e3a1; }
        .install-log .log-err  { color: #f38ba8; }
        /* Success */
        .success-icon { font-size: 4rem; text-align: center; margin-bottom: 1rem; }
        .success-links { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin: 1.5rem 0; }
        .success-link { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; padding: 1.25rem; border-radius: 10px; border: 2px solid #e5e7eb; transition: all 0.2s; text-align: center; }
        .success-link:hover { border-color: #C0392B; transform: translateY(-2px); }
        .success-link .icon { font-size: 2rem; }
        .success-link .label { font-weight: 600; font-size: 0.95rem; color: #1a1a2e; }
        .success-link .sub { font-size: 0.78rem; color: #6b7280; }
        #dbTestResult { display: none; margin-top: 0.75rem; }
        /* Password strength */
        .pass-strength { height: 4px; border-radius: 2px; margin-top: 0.4rem; transition: all 0.3s; }
        .strength-0 { width: 0; background: #e5e7eb; }
        .strength-1 { width: 25%; background: #dc2626; }
        .strength-2 { width: 50%; background: #d97706; }
        .strength-3 { width: 75%; background: #2563eb; }
        .strength-4 { width: 100%; background: #16a34a; }
    </style>
</head>
<body>
<div class="installer">

    <!-- Marca -->
    <div class="installer-brand">
        <h1>🌮 La Chingada</h1>
        <p>Asistente de Instalación &mdash; Restaurante Mexicano</p>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>
                <?php $stepTitles = [1=>'Verificar Requisitos',2=>'Configurar Base de Datos',3=>'Configurar Sitio',4=>'Instalar',5=>'¡Listo!']; ?>
                Paso <?= $step ?>: <?= $stepTitles[$step] ?? '' ?>
            </h2>
            <p>Sigue los pasos para instalar La Chingada en tu servidor.</p>
        </div>

        <div class="card-body">

            <!-- Indicador de pasos -->
            <div class="steps">
                <?php foreach ([1=>'Requisitos',2=>'Base de Datos',3=>'Sitio',4=>'Instalar',5=>'¡Listo!'] as $s => $label): ?>
                <div class="step-item <?= $s < $step ? 'done' : ($s === $step ? 'active' : '') ?>">
                    <div class="step-num"><?= $s < $step ? '✓' : $s ?></div>
                    <div class="step-label"><?= $label ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Errores globales -->
            <?php foreach ($errors as $err): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>

            <!-- ─── PASO 1: Requisitos ─── -->
            <?php if ($step === 1): ?>
            <p style="margin-bottom:1.25rem;color:#6b7280;font-size:0.9rem;">Verificamos que tu servidor cumple los requisitos mínimos para instalar La Chingada.</p>

            <?php foreach ($checks as $check): ?>
            <div class="check-item">
                <span class="<?= $check['ok'] ? 'check-ok' : 'check-fail' ?>"><?= $check['ok'] ? '✓' : '✗' ?></span>
                <span class="check-label"><?= htmlspecialchars($check['label']) ?></span>
                <?php if ($check['info']): ?><span class="check-info"><?= htmlspecialchars($check['info']) ?></span><?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php $allOk = !in_array(false, array_column($checks, 'ok')); ?>
            <?php if ($allOk): ?>
            <div class="alert alert-success" style="margin-top:1rem;">✓ ¡Tu servidor cumple todos los requisitos! Puedes continuar.</div>
            <?php else: ?>
            <div class="alert alert-warning" style="margin-top:1rem;">⚠ Algunos requisitos no se cumplen. Contacta a tu proveedor de hosting.</div>
            <?php endif; ?>

            <form method="POST" action="?step=1">
                <div class="btn-group">
                    <button type="submit" class="btn-primary" <?= !$allOk ? 'disabled' : '' ?>>Continuar →</button>
                </div>
            </form>

            <!-- ─── PASO 2: Base de Datos ─── -->
            <?php elseif ($step === 2): ?>
            <form method="POST" action="?step=2" id="dbForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Host de la Base de Datos *</label>
                        <input type="text" name="db_host" value="<?= htmlspecialchars($d['db_host'] ?? 'localhost') ?>" required>
                        <p class="form-hint">Generalmente "localhost"</p>
                    </div>
                    <div class="form-group">
                        <label>Nombre de la Base de Datos *</label>
                        <input type="text" name="db_name" value="<?= htmlspecialchars($d['db_name'] ?? '') ?>" required placeholder="lachingada_db">
                    </div>
                    <div class="form-group">
                        <label>Usuario de la Base de Datos *</label>
                        <input type="text" name="db_user" value="<?= htmlspecialchars($d['db_user'] ?? '') ?>" required placeholder="usuario_bd">
                    </div>
                    <div class="form-group">
                        <label>Contraseña de la Base de Datos</label>
                        <input type="password" name="db_pass" value="<?= htmlspecialchars($d['db_pass'] ?? '') ?>" placeholder="Dejar en blanco si no hay">
                    </div>
                </div>
                <div class="form-group">
                    <label>Prefijo de Tablas</label>
                    <input type="text" name="db_prefix" value="<?= htmlspecialchars($d['db_prefix'] ?? 'lc_') ?>" placeholder="lc_" style="max-width:200px">
                    <p class="form-hint">Prefijo para las tablas en la BD. Útil si compartes la base de datos.</p>
                </div>

                <!-- Test de conexión -->
                <button type="button" class="btn-secondary" onclick="testDbConnection(event)">🔌 Probar Conexión</button>
                <div class="alert" id="dbTestResult"></div>

                <div class="btn-group">
                    <a href="?step=1" class="btn-secondary">← Atrás</a>
                    <button type="submit" class="btn-primary">Continuar →</button>
                </div>
            </form>

            <!-- ─── PASO 3: Configuración del Sitio ─── -->
            <?php elseif ($step === 3): ?>
            <form method="POST" action="?step=3">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre del Restaurante *</label>
                        <input type="text" name="site_name" value="<?= htmlspecialchars($d['site_name'] ?? 'La Chingada') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email del Administrador *</label>
                        <input type="email" name="admin_email" value="<?= htmlspecialchars($d['admin_email'] ?? '') ?>" required placeholder="admin@tudominio.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>URL del Sitio (dominio principal) *</label>
                    <input type="url" name="site_url" value="<?= htmlspecialchars($d['site_url'] ?? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?>" required placeholder="https://tudominio.com">
                    <p class="form-hint">Sin barra final. Ej: https://lachingada.com &mdash; Aquí puedes poner cualquier dominio donde instales el sitio.</p>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Contraseña del Administrador *</label>
                        <input type="password" name="admin_pass" id="adminPass" required placeholder="Mínimo 8 caracteres" oninput="checkPassStrength(this.value)">
                        <div class="pass-strength strength-0" id="passStrength"></div>
                        <p class="form-hint">Mínimo 8 caracteres. Usa mayúsculas, números y símbolos.</p>
                    </div>
                    <div class="form-group">
                        <label>Confirmar Contraseña *</label>
                        <input type="password" name="admin_pass2" required placeholder="Repetir contraseña">
                    </div>
                </div>
                <div class="alert alert-info">ℹ El usuario admin será <strong>admin</strong>. Puedes cambiarlo después desde el panel.</div>
                <div class="btn-group">
                    <a href="?step=2" class="btn-secondary">← Atrás</a>
                    <button type="submit" class="btn-primary">Continuar →</button>
                </div>
            </form>

            <!-- ─── PASO 4: Instalación ─── -->
            <?php elseif ($step === 4): ?>
            <p style="margin-bottom:1.25rem;color:#6b7280;font-size:0.9rem;">Revisa el resumen antes de instalar. Este proceso creará las tablas y los datos de ejemplo.</p>

            <div style="background:#f9fafb;border-radius:8px;padding:1rem;margin-bottom:1.5rem;font-size:0.875rem;">
                <p><strong>BD Host:</strong> <?= htmlspecialchars($d['dbHost'] ?? $d['db_host'] ?? '') ?></p>
                <p><strong>Base de Datos:</strong> <?= htmlspecialchars($d['dbName'] ?? $d['db_name'] ?? '') ?></p>
                <p><strong>Sitio:</strong> <?= htmlspecialchars($d['siteName'] ?? $d['site_name'] ?? '') ?></p>
                <p><strong>URL:</strong> <?= htmlspecialchars($d['siteUrl'] ?? $d['site_url'] ?? '') ?></p>
                <p><strong>Email admin:</strong> <?= htmlspecialchars($d['adminEmail'] ?? $d['admin_email'] ?? '') ?></p>
            </div>

            <div class="alert alert-warning">⚠ Si ya hay tablas con el mismo prefijo, serán preservadas (usa ON DUPLICATE KEY). Asegúrate de hacer backup antes.</div>

            <form method="POST" action="?step=4" id="installForm">
                <div class="btn-group">
                    <a href="?step=3" class="btn-secondary">← Atrás</a>
                    <button type="submit" class="btn-primary" id="installBtn" onclick="this.disabled=true;this.textContent='Instalando...';this.form.submit()">🚀 Instalar Ahora</button>
                </div>
            </form>

            <!-- ─── PASO 5: Completado ─── -->
            <?php elseif ($step === 5): ?>
            <div class="success-icon">🎉</div>
            <h3 style="text-align:center;font-family:'Playfair Display',serif;font-size:1.5rem;margin-bottom:0.5rem;color:#1a1a2e;">¡Instalación Completada!</h3>
            <p style="text-align:center;color:#6b7280;margin-bottom:1.5rem;">La Chingada ha sido instalada correctamente en tu servidor.</p>

            <?php if ($installLog): ?>
            <div class="install-log">
                <?php foreach ($installLog as $line): ?>
                <div class="log-ok"><?= htmlspecialchars($line) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="success-links">
                <?php $siteUrl = $d['siteUrl'] ?? $d['site_url'] ?? ''; ?>
                <a href="<?= htmlspecialchars($siteUrl) ?>/" class="success-link" target="_blank">
                    <span class="icon">🌮</span>
                    <span class="label">Ver el Sitio</span>
                    <span class="sub">Abre en nueva pestaña</span>
                </a>
                <a href="<?= htmlspecialchars($siteUrl) ?>/admin/" class="success-link" target="_blank">
                    <span class="icon">⚙️</span>
                    <span class="label">Panel Admin</span>
                    <span class="sub">Usuario: admin</span>
                </a>
            </div>

            <div class="alert alert-error">
                <div>
                    <strong>🔒 ¡Importante por seguridad!</strong><br>
                    Debes eliminar el archivo <code>install.php</code> inmediatamente para proteger tu instalación.
                </div>
            </div>

            <div style="text-align:center;margin-top:1rem;">
                <button class="btn-danger" onclick="deleteInstaller()">🗑 Eliminar install.php ahora</button>
            </div>
            <?php endif; ?>

        </div><!-- /card-body -->
    </div><!-- /card -->

</div><!-- /installer -->

<script>
function checkPassStrength(pass) {
    let score = 0;
    if (pass.length >= 8) score++;
    if (/[A-Z]/.test(pass)) score++;
    if (/[0-9]/.test(pass)) score++;
    if (/[^a-zA-Z0-9]/.test(pass)) score++;
    const bar = document.getElementById('passStrength');
    if (bar) bar.className = `pass-strength strength-${score}`;
}

function deleteInstaller() {
    if (!confirm('¿Eliminar install.php? Esta acción no se puede deshacer.')) return;
    fetch('/install.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=delete_installer'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ install.php eliminado correctamente. El sitio está asegurado.');
            window.location.href = '/admin/';
        }
    })
    .catch(() => alert('Error al eliminar. Elimínalo manualmente via FTP.'));
}

window.testDbConnection = async function(event) {
    event.preventDefault();
    const btn = event.target;
    const form = document.getElementById('dbForm');
    const resultEl = document.getElementById('dbTestResult');
    btn.disabled = true;
    btn.textContent = 'Probando...';
    try {
        const res  = await fetch('/install.php?action=test_db', { method: 'POST', body: new FormData(form) });
        const data = await res.json();
        resultEl.className = `alert alert-${data.success ? 'success' : 'error'}`;
        resultEl.textContent = data.message;
        resultEl.style.display = 'flex';
    } catch (e) {
        resultEl.className = 'alert alert-error';
        resultEl.textContent = 'Error de conexión con el servidor.';
        resultEl.style.display = 'flex';
    } finally {
        btn.disabled = false;
        btn.textContent = '🔌 Probar Conexión';
    }
};
</script>
</body>
</html>
