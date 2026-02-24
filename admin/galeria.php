<?php
/**
 * La Chingada - Gestión de Galería
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';

// POST: Subir imágenes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_images'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $album    = sanitizeText($_POST['album'] ?? 'general');
        $uploaded = 0;

        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'tmp_name' => $tmpName,
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                ];
                $path = uploadImage($file, 'gallery');
                if ($path) {
                    $title = pathinfo($_FILES['images']['name'][$i], PATHINFO_FILENAME);
                    $maxOrder = dbQueryOne("SELECT MAX(sort_order) as m FROM " . DB_PREFIX . "gallery")['m'] ?? 0;
                    dbInsert(
                        "INSERT INTO " . DB_PREFIX . "gallery (image,title,album,sort_order,active) VALUES (?,?,?,?,1)",
                        [$path, $title, $album, (int)$maxOrder + 1]
                    );
                    $uploaded++;
                }
            }
        }
        $msg = $uploaded > 0 ? "$uploaded imagen(es) subida(s) correctamente." : 'No se pudo subir ninguna imagen. Verifica el formato y tamaño (máx 5MB).';
        if ($uploaded === 0) $msgType = 'error';
    }
}

// POST: Eliminar imagen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $id  = (int)($_POST['image_id'] ?? 0);
        $img = dbQueryOne("SELECT * FROM " . DB_PREFIX . "gallery WHERE id = ?", [$id]);
        if ($img) {
            deleteImage($img['image']);
            dbExecute("DELETE FROM " . DB_PREFIX . "gallery WHERE id = ?", [$id]);
            $msg = 'Imagen eliminada.';
        }
    }
}

// POST: Actualizar título
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_title'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $id    = (int)($_POST['image_id'] ?? 0);
        $title = sanitizeText($_POST['title'] ?? '');
        dbExecute("UPDATE " . DB_PREFIX . "gallery SET title = ? WHERE id = ?", [$title, $id]);
        if (isAjax()) { jsonResponse(true, 'Título actualizado.'); }
        $msg = 'Título actualizado.';
    }
}

// Obtener imágenes
$filterAlbum = sanitizeText($_GET['album'] ?? '');
$sql    = "SELECT * FROM " . DB_PREFIX . "gallery WHERE 1=1";
$params = [];
if ($filterAlbum) { $sql .= " AND album = ?"; $params[] = $filterAlbum; }
$sql .= " ORDER BY sort_order ASC, id DESC";
$images = dbQuery($sql, $params);

$albums = dbQuery("SELECT DISTINCT album FROM " . DB_PREFIX . "gallery ORDER BY album ASC");

renderAdminLayout('Galería de Fotos', function() use ($images, $albums, $filterAlbum, $csrf, $msg, $msgType) {
?>

<?php if ($msg): ?>
<div class="admin-alert admin-alert--<?= e($msgType) ?>" style="margin-bottom:1.25rem;">
    <?= $msgType === 'success' ? '✓' : '⚠' ?> <?= e($msg) ?>
</div>
<?php endif; ?>

<!-- Subir imágenes -->
<div class="admin-card" style="margin-bottom:1.5rem;">
    <div class="admin-card__header"><span class="admin-card__title">Subir Imágenes</span></div>
    <div class="admin-card__body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="upload_images" value="1">
            <div class="admin-form-grid">
                <div class="admin-form-group">
                    <label>Álbum / Sección</label>
                    <select name="album">
                        <option value="general">General</option>
                        <option value="platos">Platos</option>
                        <option value="ambiente">Ambiente</option>
                        <option value="eventos">Eventos</option>
                        <?php foreach ($albums as $a): if (!in_array($a['album'], ['general','platos','ambiente','eventos'])): ?>
                        <option value="<?= attr($a['album']) ?>"><?= e($a['album']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group" style="align-self:end;">
                    <input type="file" name="images[]" accept="image/*" multiple required>
                    <p class="hint">Selecciona múltiples imágenes. JPG, PNG, WebP. Máx 5MB c/u.</p>
                </div>
            </div>
            <button type="submit" class="btn-admin btn-admin--primary" style="margin-top:0.5rem;">
                ↑ Subir Imágenes
            </button>
        </form>
    </div>
</div>

<!-- Filtros -->
<div class="admin-table-card">
    <div class="admin-table-card__header">
        <span class="admin-table-card__title">Galería (<?= count($images) ?> fotos)</span>
        <div style="display:flex;gap:0.5rem;">
            <a href="?" class="btn-admin btn-admin--sm <?= !$filterAlbum ? 'btn-admin--primary' : 'btn-admin--secondary' ?>">Todas</a>
            <?php foreach ($albums as $a): ?>
            <a href="?album=<?= urlencode($a['album']) ?>"
               class="btn-admin btn-admin--sm <?= $filterAlbum === $a['album'] ? 'btn-admin--primary' : 'btn-admin--secondary' ?>">
                <?= e(ucfirst($a['album'])) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="padding:1.5rem;">
        <?php if (empty($images)): ?>
        <div style="text-align:center;padding:3rem;color:#9ca3af;">
            <div style="font-size:3rem;margin-bottom:1rem;">📷</div>
            <p>No hay imágenes. Sube algunas arriba.</p>
        </div>
        <?php else: ?>
        <div class="gallery-grid">
            <?php foreach ($images as $img):
                $url = str_starts_with($img['image'], 'assets/') ? SITE_URL.'/'.$img['image'] : uploadUrl($img['image']);
            ?>
            <div class="gallery-item" data-id="<?= $img['id'] ?>">
                <img src="<?= e($url) ?>" alt="<?= e($img['title'] ?? '') ?>" loading="lazy">
                <div class="gallery-item__actions">
                    <button type="button"
                            onclick="editTitle(<?= $img['id'] ?>, this)"
                            data-title="<?= attr($img['title'] ?? '') ?>"
                            class="action-btn action-btn--edit" title="Editar título">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                    </button>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="delete_image" value="1">
                        <input type="hidden" name="image_id" value="<?= $img['id'] ?>">
                        <button type="submit" class="action-btn action-btn--delete" title="Eliminar"
                                data-confirm="¿Eliminar esta imagen?">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        </button>
                    </form>
                </div>
                <div style="padding:0.5rem;background:#f8fafc;font-size:0.75rem;color:#6b7280;text-overflow:ellipsis;overflow:hidden;white-space:nowrap;">
                    <?= e($img['title'] ?? 'Sin título') ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function editTitle(id, btn) {
    const title    = prompt('Editar título de la imagen:', btn.dataset.title || '');
    if (title === null) return;
    const formData = new FormData();
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    formData.append('update_title', '1');
    formData.append('image_id', id);
    formData.append('title', title);
    fetch(window.location.href, { method:'POST', body:formData, headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(r => r.json())
        .then(d => { if(d.success){ btn.dataset.title = title; showAdminToast('Título actualizado.'); } });
}
</script>

<?php }, 'galeria'); ?>
