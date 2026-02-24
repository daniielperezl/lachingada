<?php
/**
 * La Chingada - Configuración General del Sitio
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';

// AJAX: Toggle mantenimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAjax()) {
    if (!adminVerifyCsrf()) { jsonResponse(false, 'CSRF inválido.'); }
    if (($_POST['action'] ?? '') === 'toggle_maintenance') {
        $val = $_POST['value'] === '1' ? '1' : '0';
        setSetting('maintenance_mode', $val);
        jsonResponse(true, 'Modo actualizado.');
    }
}

// POST: Guardar configuración
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_config'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $fields = [
            'site_name','slogan','site_description','address','phone','contact_email',
            'mail_from','whatsapp_number','whatsapp_message','schedule','schema_hours',
            'social_instagram','social_facebook','social_tiktok',
            'maps_embed_url','latitude','longitude',
            'color_primary','color_secondary','maintenance_mode',
            'price_range','cuisine_type',
        ];

        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                setSetting($f, sanitizeText($_POST[$f]));
            }
        }

        // Subir logo
        if (!empty($_FILES['logo']['name'])) {
            $uploaded = uploadImage($_FILES['logo'], 'brand');
            if ($uploaded) setSetting('logo', $uploaded);
        }

        // Subir favicon
        if (!empty($_FILES['favicon']['name'])) {
            $uploaded = uploadImage($_FILES['favicon'], 'brand');
            if ($uploaded) setSetting('favicon', $uploaded);
        }

        $msg = 'Configuración guardada correctamente.';
    }
}

// Cargar configuración actual
$cfg = [
    'site_name'         => getSetting('site_name', 'La Chingada'),
    'slogan'            => getSetting('slogan'),
    'site_description'  => getSetting('site_description'),
    'address'           => getSetting('address'),
    'phone'             => getSetting('phone'),
    'contact_email'     => getSetting('contact_email'),
    'mail_from'         => getSetting('mail_from'),
    'whatsapp_number'   => getSetting('whatsapp_number'),
    'whatsapp_message'  => getSetting('whatsapp_message'),
    'schedule'          => getSetting('schedule'),
    'schema_hours'      => getSetting('schema_hours'),
    'social_instagram'  => getSetting('social_instagram'),
    'social_facebook'   => getSetting('social_facebook'),
    'social_tiktok'     => getSetting('social_tiktok'),
    'maps_embed_url'    => getSetting('maps_embed_url'),
    'latitude'          => getSetting('latitude'),
    'longitude'         => getSetting('longitude'),
    'color_primary'     => getSetting('color_primary', '#C0392B'),
    'color_secondary'   => getSetting('color_secondary', '#E67E22'),
    'maintenance_mode'  => getSetting('maintenance_mode', '0'),
    'price_range'       => getSetting('price_range', '$$'),
    'cuisine_type'      => getSetting('cuisine_type', 'Mexican'),
    'logo'              => getSetting('logo', ''),
    'favicon'           => getSetting('favicon', ''),
];

renderAdminLayout('Configuración General', function() use ($cfg, $csrf, $msg, $msgType) {
    $logoUrl = $cfg['logo'] ? uploadUrl($cfg['logo']) : ASSETS_URL . '/images/logo.svg';
?>

<?php if ($msg): ?>
<div class="admin-alert admin-alert--<?= e($msgType) ?>" style="margin-bottom:1.25rem;">
    <?= $msg ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<input type="hidden" name="save_config" value="1">

<div class="admin-tabs">
    <div class="admin-tab active" data-tab="general">General</div>
    <div class="admin-tab" data-tab="contacto">Contacto y Horarios</div>
    <div class="admin-tab" data-tab="redes">Redes Sociales</div>
    <div class="admin-tab" data-tab="apariencia">Apariencia</div>
</div>

<!-- ─── General ─── -->
<div data-tab-panel="general">
<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Información del Restaurante</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Nombre del Restaurante</label>
                <input type="text" name="site_name" value="<?= attr($cfg['site_name']) ?>">
            </div>
            <div class="admin-form-group">
                <label>Slogan</label>
                <input type="text" name="slogan" value="<?= attr($cfg['slogan']) ?>" placeholder="Auténtica Cocina Mexicana">
            </div>
            <div class="admin-form-group full-width">
                <label>Descripción del sitio (SEO)</label>
                <textarea name="site_description" rows="3"><?= e($cfg['site_description']) ?></textarea>
            </div>
            <div class="admin-form-group">
                <label>Tipo de cocina (Schema.org)</label>
                <input type="text" name="cuisine_type" value="<?= attr($cfg['cuisine_type']) ?>" placeholder="Mexican">
            </div>
            <div class="admin-form-group">
                <label>Rango de precios</label>
                <select name="price_range">
                    <?php foreach (['$'=>'$ (Económico)','$$'=>'$$ (Moderado)','$$$'=>'$$$ (Caro)','$$$$'=>'$$$$ (Lujo)'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $cfg['price_range'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-form-group">
                <label>Email de notificaciones</label>
                <input type="email" name="mail_from" value="<?= attr($cfg['mail_from']) ?>">
            </div>
            <div class="admin-form-group">
                <label>Logo del sitio</label>
                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <img src="<?= e($logoUrl) ?>" style="height:50px;border:1px solid #e5e7eb;border-radius:8px;padding:4px;" alt="logo actual">
                    <input type="file" name="logo" accept="image/*">
                </div>
                <p class="hint">SVG, PNG o JPG. Fondo transparente recomendado.</p>
            </div>
            <div class="admin-form-group">
                <label>Favicon</label>
                <input type="file" name="favicon" accept="image/*">
                <p class="hint">ICO, PNG 32×32. Se mostrará en la pestaña del navegador.</p>
            </div>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">WhatsApp</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Número de WhatsApp</label>
                <input type="text" name="whatsapp_number" value="<?= attr($cfg['whatsapp_number']) ?>" placeholder="573001234567">
                <p class="hint">Formato internacional sin + ni espacios. Ej: 573001234567</p>
            </div>
            <div class="admin-form-group">
                <label>Mensaje predeterminado</label>
                <input type="text" name="whatsapp_message" value="<?= attr($cfg['whatsapp_message']) ?>">
            </div>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Modo Mantenimiento</span></div>
    <div class="admin-card__body">
        <label class="toggle-switch">
            <input type="checkbox" name="maintenance_mode" value="1" id="maintenanceToggle" <?= $cfg['maintenance_mode'] === '1' ? 'checked' : '' ?>>
            <div class="toggle-switch__track"></div>
            <span class="toggle-switch__label">Activar modo mantenimiento</span>
        </label>
        <p class="hint" style="margin-top:0.5rem;">Cuando está activo, los visitantes ven una página "Volvemos pronto".</p>
    </div>
</div>
</div>

<!-- ─── Contacto ─── -->
<div data-tab-panel="contacto" style="display:none">
<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Datos de Contacto</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group full-width">
                <label>Dirección completa</label>
                <input type="text" name="address" value="<?= attr($cfg['address']) ?>">
            </div>
            <div class="admin-form-group">
                <label>Teléfono</label>
                <input type="text" name="phone" value="<?= attr($cfg['phone']) ?>" placeholder="+57 300 000 0000">
            </div>
            <div class="admin-form-group">
                <label>Email de contacto</label>
                <input type="email" name="contact_email" value="<?= attr($cfg['contact_email']) ?>">
            </div>
            <div class="admin-form-group full-width">
                <label>Horarios de atención</label>
                <textarea name="schedule" rows="4"><?= e($cfg['schedule']) ?></textarea>
                <p class="hint">Separa cada línea con |. Ej: Lunes a Jueves: 12pm - 10pm | Viernes: 12pm - 11pm</p>
            </div>
            <div class="admin-form-group full-width">
                <label>Horarios para Schema.org</label>
                <input type="text" name="schema_hours" value="<?= attr($cfg['schema_hours']) ?>" placeholder="Mo-Fr 12:00-22:00, Sa-Su 12:00-23:00">
            </div>
            <div class="admin-form-group full-width">
                <label>URL Embed de Google Maps</label>
                <input type="url" name="maps_embed_url" value="<?= attr($cfg['maps_embed_url']) ?>" placeholder="https://maps.google.com/maps?q=...&output=embed">
                <p class="hint">Ve a Google Maps → Compartir → Insertar mapa → copia la URL del src.</p>
            </div>
            <div class="admin-form-group">
                <label>Latitud</label>
                <input type="text" name="latitude" value="<?= attr($cfg['latitude']) ?>" placeholder="10.3910">
            </div>
            <div class="admin-form-group">
                <label>Longitud</label>
                <input type="text" name="longitude" value="<?= attr($cfg['longitude']) ?>" placeholder="-75.4794">
            </div>
        </div>
    </div>
</div>
</div>

<!-- ─── Redes Sociales ─── -->
<div data-tab-panel="redes" style="display:none">
<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Redes Sociales</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Instagram</label>
                <input type="url" name="social_instagram" value="<?= attr($cfg['social_instagram']) ?>" placeholder="https://instagram.com/...">
            </div>
            <div class="admin-form-group">
                <label>Facebook</label>
                <input type="url" name="social_facebook" value="<?= attr($cfg['social_facebook']) ?>" placeholder="https://facebook.com/...">
            </div>
            <div class="admin-form-group">
                <label>TikTok</label>
                <input type="url" name="social_tiktok" value="<?= attr($cfg['social_tiktok']) ?>" placeholder="https://tiktok.com/...">
            </div>
        </div>
    </div>
</div>
</div>

<!-- ─── Apariencia ─── -->
<div data-tab-panel="apariencia" style="display:none">
<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Colores del Sitio</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Color Primario</label>
                <div class="color-input-group">
                    <input type="color" value="<?= attr($cfg['color_primary']) ?>" oninput="this.nextElementSibling.value=this.value">
                    <input type="text" name="color_primary" value="<?= attr($cfg['color_primary']) ?>" maxlength="7" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value))this.previousElementSibling.value=this.value">
                </div>
                <p class="hint">Color principal para botones y acentos.</p>
            </div>
            <div class="admin-form-group">
                <label>Color Secundario</label>
                <div class="color-input-group">
                    <input type="color" value="<?= attr($cfg['color_secondary']) ?>" oninput="this.nextElementSibling.value=this.value">
                    <input type="text" name="color_secondary" value="<?= attr($cfg['color_secondary']) ?>" maxlength="7" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value))this.previousElementSibling.value=this.value">
                </div>
                <p class="hint">Color secundario para detalles y degradados.</p>
            </div>
        </div>

        <div style="margin-top:1.5rem;padding:1rem;background:var(--admin-body-bg);border-radius:10px;">
            <p style="font-size:0.875rem;margin-bottom:0.75rem;font-weight:600;">Vista previa:</p>
            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                <div style="height:40px;width:100px;background:<?= e($cfg['color_primary']) ?>;border-radius:8px;"></div>
                <div style="height:40px;width:100px;background:<?= e($cfg['color_secondary']) ?>;border-radius:8px;"></div>
                <div style="height:40px;flex:1;background:linear-gradient(135deg,<?= e($cfg['color_primary']) ?>,<?= e($cfg['color_secondary']) ?>);border-radius:8px;"></div>
            </div>
        </div>
    </div>
</div>
</div>

<div style="padding:1.5rem 0;">
    <button type="submit" class="btn-admin btn-admin--primary" style="padding:0.75rem 2rem;font-size:1rem;">
        ✓ Guardar Configuración
    </button>
</div>
</form>

<?php }, 'configuracion'); ?>
