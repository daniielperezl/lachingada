<?php
/**
 * La Chingada - Editor de Páginas (Contenido de secciones)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';

// POST: Guardar testimonial
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_testimonial'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $name   = sanitizeText($_POST['t_name']   ?? '');
        $text   = sanitizeText($_POST['t_text']   ?? '');
        $source = sanitizeText($_POST['t_source'] ?? 'Google');
        $rating = max(1, min(5, (int)($_POST['t_rating'] ?? 5)));
        $maxOrd = dbQueryOne("SELECT MAX(sort_order) as m FROM " . DB_PREFIX . "testimonials")['m'] ?? 0;
        if ($name && $text) {
            dbInsert("INSERT INTO " . DB_PREFIX . "testimonials (name, text, source, rating, active, sort_order) VALUES (?,?,?,?,1,?)",
                [$name, $text, $source, $rating, (int)$maxOrd + 1]);
            $msg = 'Testimonio agregado.';
        } else { $msg = 'Nombre y texto son requeridos.'; $msgType = 'error'; }
    }
}

// POST: Eliminar testimonial
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_testimonial'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        dbExecute("DELETE FROM " . DB_PREFIX . "testimonials WHERE id = ?", [(int)($_POST['t_id'] ?? 0)]);
        $msg = 'Testimonio eliminado.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $textFields = [
            'hero_title','hero_subtitle','hero_subtitle_accent','hero_cta_text',
            'historia_title','historia_text1','historia_text2',
            'menu_section_title','menu_section_subtitle',
            'gallery_title','gallery_subtitle',
            'testimonios_title',
            'cta_title','cta_subtitle',
        ];

        foreach ($textFields as $f) {
            if (isset($_POST[$f])) {
                setSetting($f, sanitizeText($_POST[$f]));
            }
        }

        // Imágenes
        if (!empty($_FILES['hero_bg']['name'])) {
            $up = uploadImage($_FILES['hero_bg'], 'pages');
            if ($up) setSetting('hero_bg', $up);
        }
        if (!empty($_FILES['historia_img']['name'])) {
            $up = uploadImage($_FILES['historia_img'], 'pages');
            if ($up) setSetting('historia_img', $up);
        }

        $msg = 'Contenido de la página guardado correctamente.';
    }
}

// Cargar valores actuales
$vals = [];
$settingKeys = [
    'hero_title','hero_subtitle','hero_subtitle_accent','hero_cta_text','hero_bg',
    'historia_title','historia_text1','historia_text2','historia_img',
    'menu_section_title','menu_section_subtitle',
    'gallery_title','gallery_subtitle',
    'testimonios_title',
    'cta_title','cta_subtitle',
];
foreach ($settingKeys as $k) $vals[$k] = getSetting($k);

// Testimonios
$testimonials = dbQuery("SELECT * FROM " . DB_PREFIX . "testimonials ORDER BY sort_order ASC");

renderAdminLayout('Editor de Páginas', function() use ($vals, $csrf, $msg, $msgType, $testimonials) {
    $heroBgUrl  = $vals['hero_bg']    ? uploadUrl($vals['hero_bg'])    : ASSETS_URL . '/images/hero-bg.svg';
    $historiaUrl= $vals['historia_img']? uploadUrl($vals['historia_img']): ASSETS_URL . '/images/historia.svg';
?>

<?php if ($msg): ?>
<div class="admin-alert admin-alert--<?= e($msgType) ?>" style="margin-bottom:1.25rem;">✓ <?= e($msg) ?></div>
<?php endif; ?>

<div class="admin-tabs">
    <div class="admin-tab active" data-tab="landing">Landing Page</div>
    <div class="admin-tab" data-tab="testimonios">Testimonios</div>
</div>

<!-- LANDING PAGE -->
<div data-tab-panel="landing">
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<input type="hidden" name="save_page" value="1">

<!-- HERO -->
<div class="admin-card" style="margin-bottom:1.25rem;">
    <div class="admin-card__header"><span class="admin-card__title">🦸 Sección Hero (portada)</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Título principal</label>
                <input type="text" name="hero_title" value="<?= attr($vals['hero_title'] ?? 'La Chingada') ?>">
            </div>
            <div class="admin-form-group">
                <label>Texto acento (segunda línea, en naranja)</label>
                <input type="text" name="hero_subtitle_accent" value="<?= attr($vals['hero_subtitle_accent'] ?? '') ?>">
            </div>
            <div class="admin-form-group full-width">
                <label>Subtítulo hero</label>
                <input type="text" name="hero_subtitle" value="<?= attr($vals['hero_subtitle'] ?? '') ?>">
            </div>
            <div class="admin-form-group">
                <label>Texto del botón CTA</label>
                <input type="text" name="hero_cta_text" value="<?= attr($vals['hero_cta_text'] ?? 'Reservar Mesa') ?>">
            </div>
            <div class="admin-form-group">
                <label>Imagen / fondo del hero</label>
                <div style="margin-bottom:0.5rem;">
                    <img src="<?= e($heroBgUrl) ?>" style="max-height:80px;border-radius:8px;border:1px solid #e5e7eb;" alt="hero bg">
                </div>
                <input type="file" name="hero_bg" accept="image/*">
                <p class="hint">Recomendado 1920×1080px. JPG, PNG o WebP.</p>
            </div>
        </div>
    </div>
</div>

<!-- HISTORIA -->
<div class="admin-card" style="margin-bottom:1.25rem;">
    <div class="admin-card__header"><span class="admin-card__title">📖 Sección Nuestra Historia</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group full-width">
                <label>Título de la sección</label>
                <input type="text" name="historia_title" value="<?= attr($vals['historia_title'] ?? '') ?>">
            </div>
            <div class="admin-form-group full-width">
                <label>Párrafo 1</label>
                <textarea name="historia_text1" rows="4"><?= e($vals['historia_text1'] ?? '') ?></textarea>
            </div>
            <div class="admin-form-group full-width">
                <label>Párrafo 2</label>
                <textarea name="historia_text2" rows="4"><?= e($vals['historia_text2'] ?? '') ?></textarea>
            </div>
            <div class="admin-form-group">
                <label>Imagen de la sección</label>
                <div style="margin-bottom:0.5rem;">
                    <img src="<?= e($historiaUrl) ?>" style="max-height:80px;border-radius:8px;border:1px solid #e5e7eb;" alt="historia img">
                </div>
                <input type="file" name="historia_img" accept="image/*">
            </div>
        </div>
    </div>
</div>

<!-- MENÚ DESTACADO -->
<div class="admin-card" style="margin-bottom:1.25rem;">
    <div class="admin-card__header"><span class="admin-card__title">🌮 Sección Platos Destacados</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Título</label>
                <input type="text" name="menu_section_title" value="<?= attr($vals['menu_section_title'] ?? '') ?>">
            </div>
            <div class="admin-form-group">
                <label>Subtítulo</label>
                <input type="text" name="menu_section_subtitle" value="<?= attr($vals['menu_section_subtitle'] ?? '') ?>">
            </div>
        </div>
        <p style="font-size:0.8rem;color:#6b7280;margin-top:0.5rem;">Los platos mostrados se gestionan desde <a href="<?= ADMIN_URL ?>/menu.php" style="color:var(--admin-accent);">Gestión del Menú</a> marcándolos como "Destacado".</p>
    </div>
</div>

<!-- GALERÍA -->
<div class="admin-card" style="margin-bottom:1.25rem;">
    <div class="admin-card__header"><span class="admin-card__title">📸 Sección Galería</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Título</label>
                <input type="text" name="gallery_title" value="<?= attr($vals['gallery_title'] ?? '') ?>">
            </div>
            <div class="admin-form-group">
                <label>Subtítulo</label>
                <input type="text" name="gallery_subtitle" value="<?= attr($vals['gallery_subtitle'] ?? '') ?>">
            </div>
        </div>
        <p style="font-size:0.8rem;color:#6b7280;margin-top:0.5rem;">Las fotos se gestionan desde <a href="<?= ADMIN_URL ?>/galeria.php" style="color:var(--admin-accent);">Galería</a>.</p>
    </div>
</div>

<!-- CTA FINAL -->
<div class="admin-card" style="margin-bottom:1.25rem;">
    <div class="admin-card__header"><span class="admin-card__title">📣 CTA Final (llamada a la acción)</span></div>
    <div class="admin-card__body">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label>Título</label>
                <input type="text" name="cta_title" value="<?= attr($vals['cta_title'] ?? '') ?>">
            </div>
            <div class="admin-form-group">
                <label>Subtítulo</label>
                <input type="text" name="cta_subtitle" value="<?= attr($vals['cta_subtitle'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>

<button type="submit" class="btn-admin btn-admin--primary" style="padding:0.75rem 2rem;font-size:1rem;">✓ Guardar Cambios</button>
</form>
</div>

<!-- TESTIMONIOS -->
<div data-tab-panel="testimonios" style="display:none">
<div class="admin-card">
    <div class="admin-card__header">
        <span class="admin-card__title">⭐ Testimonios</span>
    </div>
    <div class="admin-card__body">
        <p style="font-size:0.875rem;color:#6b7280;margin-bottom:1.25rem;">Agrega, edita o elimina los testimonios mostrados en la página de inicio.</p>

        <!-- Formulario agregar -->
        <form method="POST" style="background:#f8fafc;padding:1.25rem;border-radius:10px;margin-bottom:1.5rem;">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="save_testimonial" value="1">
            <div class="admin-form-grid">
                <div class="admin-form-group">
                    <label>Nombre</label>
                    <input type="text" name="t_name" placeholder="Ej: María García" required>
                </div>
                <div class="admin-form-group">
                    <label>Fuente</label>
                    <select name="t_source">
                        <?php foreach (['Google','TripAdvisor','Facebook','Instagram','Directo'] as $s): ?>
                        <option value="<?= $s ?>"><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group">
                    <label>Calificación (1-5)</label>
                    <select name="t_rating">
                        <?php for ($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= str_repeat('★',$i) ?></option><?php endfor; ?>
                    </select>
                </div>
                <div class="admin-form-group full-width">
                    <label>Reseña</label>
                    <textarea name="t_text" rows="3" placeholder="Escribe la reseña…" required></textarea>
                </div>
            </div>
            <button type="submit" class="btn-admin btn-admin--primary btn-admin--sm">+ Agregar Testimonio</button>
        </form>

        <!-- Lista de testimonios -->
        <?php foreach ($testimonials as $t): ?>
        <div style="background:white;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;margin-bottom:0.75rem;display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
            <div style="flex:1">
                <div style="font-weight:600;"><?= e($t['name']) ?></div>
                <div style="font-size:0.8rem;color:#9ca3af;">via <?= e($t['source']) ?> · <?= str_repeat('★', (int)$t['rating']) ?></div>
                <p style="font-size:0.875rem;color:#6b7280;margin-top:0.4rem;"><?= e(truncate($t['text'], 120)) ?></p>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="delete_testimonial" value="1">
                <input type="hidden" name="t_id" value="<?= $t['id'] ?>">
                <button type="submit" class="action-btn action-btn--delete" data-confirm="¿Eliminar este testimonio?" title="Eliminar">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</div>

<?php }, 'paginas'); ?>
