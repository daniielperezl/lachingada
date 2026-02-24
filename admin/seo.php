<?php
/**
 * La Chingada - Configuración SEO y Pixels de Seguimiento
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_seo'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        // Guardar SEO por página
        $pages = ['home','menu','reservas','contacto'];
        foreach ($pages as $pg) {
            $title    = sanitizeText($_POST["seo_{$pg}_title"]    ?? '');
            $desc     = sanitizeText($_POST["seo_{$pg}_desc"]     ?? '');
            $keywords = sanitizeText($_POST["seo_{$pg}_keywords"] ?? '');
            $ogTitle  = sanitizeText($_POST["seo_{$pg}_og_title"] ?? '');
            $ogDesc   = sanitizeText($_POST["seo_{$pg}_og_desc"]  ?? '');
            $canonical= sanitizeText($_POST["seo_{$pg}_canonical"]?? '');

            // Subir imagen OG si se proporcionó
            $ogImage = $_POST["seo_{$pg}_og_image"] ?? '';
            if (!empty($_FILES["seo_{$pg}_og_image_file"]['name'])) {
                $up = uploadImage($_FILES["seo_{$pg}_og_image_file"], 'seo');
                if ($up) $ogImage = uploadUrl($up);
            }

            dbExecute(
                "INSERT INTO " . DB_PREFIX . "seo_pages (page,title,description,keywords,og_title,og_description,og_image,canonical)
                 VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),keywords=VALUES(keywords),
                 og_title=VALUES(og_title),og_description=VALUES(og_description),og_image=VALUES(og_image),canonical=VALUES(canonical)",
                [$pg, $title, $desc, $keywords, $ogTitle, $ogDesc, $ogImage, $canonical]
            );
        }

        // Guardar pixels e integraciones
        $integrations = [
            'ga4_id','gtm_id','meta_pixel_id','tiktok_pixel_id',
            'gsc_verification','google_ads_code','google_merchant_tag',
            'custom_head_code','custom_body_code',
        ];
        foreach ($integrations as $k) {
            if (isset($_POST[$k])) {
                // Los campos de código no se sanitizan para no romper el HTML
                $val = in_array($k, ['custom_head_code','custom_body_code','google_ads_code']) ? trim($_POST[$k]) : sanitizeText($_POST[$k]);
                setSetting($k, $val);
            }
        }

        $msg = 'Configuración SEO guardada correctamente.';
    }
}

// Cargar SEO páginas
$seoData = [];
foreach (['home','menu','reservas','contacto'] as $pg) {
    $row = dbQueryOne("SELECT * FROM " . DB_PREFIX . "seo_pages WHERE page = ?", [$pg]);
    $seoData[$pg] = $row ?: [];
}

$integrationVals = [
    'ga4_id'              => getSetting('ga4_id'),
    'gtm_id'              => getSetting('gtm_id'),
    'meta_pixel_id'       => getSetting('meta_pixel_id'),
    'tiktok_pixel_id'     => getSetting('tiktok_pixel_id'),
    'gsc_verification'    => getSetting('gsc_verification'),
    'google_ads_code'     => getSetting('google_ads_code'),
    'custom_head_code'    => getSetting('custom_head_code'),
    'custom_body_code'    => getSetting('custom_body_code'),
];

$pageLabels = ['home'=>'Inicio','menu'=>'Menú','reservas'=>'Reservas','contacto'=>'Contacto'];

renderAdminLayout('SEO & Pixels', function() use ($seoData, $integrationVals, $csrf, $msg, $msgType, $pageLabels) {
?>

<?php if ($msg): ?>
<div class="admin-alert admin-alert--<?= e($msgType) ?>" style="margin-bottom:1.25rem;"><?= e($msg) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<input type="hidden" name="save_seo" value="1">

<div class="admin-tabs">
    <?php foreach ($pageLabels as $pg => $label): ?>
    <div class="admin-tab <?= $pg === 'home' ? 'active' : '' ?>" data-tab="seo-<?= $pg ?>"><?= $label ?></div>
    <?php endforeach; ?>
    <div class="admin-tab" data-tab="seo-pixels">Pixels & Scripts</div>
</div>

<!-- ─── SEO por página ─── -->
<?php foreach ($pageLabels as $pg => $label):
    $d = $seoData[$pg] ?? [];
    $siteUrl = defined('SITE_URL') ? SITE_URL : '';
?>
<div data-tab-panel="seo-<?= $pg ?>" <?= $pg !== 'home' ? 'style="display:none"' : '' ?>>
<div class="admin-card">
    <div class="admin-card__header">
        <span class="admin-card__title">SEO - Página: <?= $label ?></span>
    </div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group full-width">
                <label>Meta Título</label>
                <input type="text" name="seo_<?= $pg ?>_title" value="<?= attr($d['title'] ?? '') ?>" placeholder="Título para buscadores (máx 60 caracteres)" maxlength="200">
            </div>
            <div class="admin-form-group full-width">
                <label>Meta Descripción</label>
                <textarea name="seo_<?= $pg ?>_desc" rows="3" placeholder="Descripción para buscadores (máx 160 caracteres)"><?= e($d['description'] ?? '') ?></textarea>
            </div>
            <div class="admin-form-group full-width">
                <label>Keywords</label>
                <input type="text" name="seo_<?= $pg ?>_keywords" value="<?= attr($d['keywords'] ?? '') ?>" placeholder="Palabras clave separadas por coma">
            </div>
            <div class="admin-form-group full-width">
                <label>URL Canónica</label>
                <input type="url" name="seo_<?= $pg ?>_canonical" value="<?= attr($d['canonical'] ?? ($siteUrl . '/' . ($pg === 'home' ? '' : $pg))) ?>" placeholder="<?= $siteUrl ?>/<?= $pg === 'home' ? '' : $pg ?>">
            </div>
        </div>

        <p style="font-weight:600;margin:1.5rem 0 0.75rem;border-top:1px solid #e5e7eb;padding-top:1.25rem;">Open Graph (redes sociales)</p>
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>OG Título</label>
                <input type="text" name="seo_<?= $pg ?>_og_title" value="<?= attr($d['og_title'] ?? '') ?>" placeholder="Título al compartir en redes">
            </div>
            <div class="admin-form-group">
                <label>OG Imagen actual</label>
                <?php if (!empty($d['og_image'])): ?>
                <img src="<?= e($d['og_image']) ?>" style="max-height:60px;border-radius:6px;" alt="OG image">
                <input type="hidden" name="seo_<?= $pg ?>_og_image" value="<?= attr($d['og_image'] ?? '') ?>">
                <?php else: ?>
                <p style="font-size:0.8rem;color:#9ca3af;">No configurada</p>
                <?php endif; ?>
            </div>
            <div class="admin-form-group full-width">
                <label>OG Descripción</label>
                <textarea name="seo_<?= $pg ?>_og_desc" rows="2"><?= e($d['og_description'] ?? '') ?></textarea>
            </div>
            <div class="admin-form-group full-width">
                <label>Subir nueva imagen OG (1200×630px recomendado)</label>
                <input type="file" name="seo_<?= $pg ?>_og_image_file" accept="image/*">
            </div>
        </div>
    </div>
</div>
</div>
<?php endforeach; ?>

<!-- ─── Pixels & Scripts ─── -->
<div data-tab-panel="seo-pixels" style="display:none">
<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Google & Meta Integrations</span></div>
    <div class="admin-card__body">
        <div class="admin-alert admin-alert--info" style="margin-bottom:1.5rem;">
            ℹ Los snippets se inyectan automáticamente en todas las páginas públicas.
        </div>
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Google Analytics 4 - Measurement ID</label>
                <input type="text" name="ga4_id" value="<?= attr($integrationVals['ga4_id']) ?>" placeholder="G-XXXXXXXXXX">
            </div>
            <div class="admin-form-group">
                <label>Google Tag Manager - Container ID</label>
                <input type="text" name="gtm_id" value="<?= attr($integrationVals['gtm_id']) ?>" placeholder="GTM-XXXXXXX">
            </div>
            <div class="admin-form-group">
                <label>Meta Pixel - Pixel ID</label>
                <input type="text" name="meta_pixel_id" value="<?= attr($integrationVals['meta_pixel_id']) ?>" placeholder="1234567890123456">
            </div>
            <div class="admin-form-group">
                <label>TikTok Pixel - Pixel ID</label>
                <input type="text" name="tiktok_pixel_id" value="<?= attr($integrationVals['tiktok_pixel_id']) ?>" placeholder="XXXXXXXXXXXXXXXXXX">
            </div>
            <div class="admin-form-group full-width">
                <label>Google Search Console - Meta tag de verificación</label>
                <input type="text" name="gsc_verification" value="<?= attr($integrationVals['gsc_verification']) ?>" placeholder="XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX">
                <p class="hint">Solo el contenido del meta tag, sin el tag completo.</p>
            </div>
            <div class="admin-form-group full-width">
                <label>Google Ads - Snippet de conversión</label>
                <textarea name="google_ads_code" class="code-editor" rows="4" placeholder="<!-- Snippet de Google Ads -->"><?= e($integrationVals['google_ads_code']) ?></textarea>
            </div>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card__header"><span class="admin-card__title">Código Personalizado</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group full-width">
                <label>Código en &lt;head&gt; (antes de &lt;/head&gt;)</label>
                <textarea name="custom_head_code" class="code-editor" rows="6" placeholder="<!-- Scripts adicionales para el <head> -->"><?= e($integrationVals['custom_head_code']) ?></textarea>
            </div>
            <div class="admin-form-group full-width">
                <label>Código en &lt;body&gt; (antes de &lt;/body&gt;)</label>
                <textarea name="custom_body_code" class="code-editor" rows="6" placeholder="<!-- Scripts adicionales antes de </body> -->"><?= e($integrationVals['custom_body_code']) ?></textarea>
            </div>
        </div>
    </div>
</div>
</div>

<div style="padding:1.5rem 0;">
    <button type="submit" class="btn-admin btn-admin--primary" style="padding:0.75rem 2rem;font-size:1rem;">
        ✓ Guardar SEO y Pixels
    </button>
</div>
</form>

<?php }, 'seo'); ?>
