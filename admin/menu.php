<?php
/**
 * La Chingada - Gestión del Menú (Categorías y Platos)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';
$action  = $_GET['action'] ?? 'list';

// ── AJAX: Reordenar ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAjax()) {
    if (!adminVerifyCsrf()) { jsonResponse(false, 'CSRF inválido.'); }
    $orders = json_decode(file_get_contents('php://input'), true)['orders'] ?? [];
    foreach ($orders as $o) {
        dbExecute("UPDATE " . DB_PREFIX . "menu_items SET sort_order = ? WHERE id = ?", [(int)$o['order'], (int)$o['id']]);
    }
    jsonResponse(true, 'Orden actualizado.');
}

// ── POST: Guardar plato ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_item'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $id          = (int)($_POST['item_id']     ?? 0);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $name        = sanitizeText($_POST['name']  ?? '');
        $descShort   = sanitizeText($_POST['description_short'] ?? '');
        $descLong    = sanitizeText($_POST['description_long']  ?? '');
        $price       = (float)str_replace(',', '.', $_POST['price'] ?? '0');
        $priceOrig   = !empty($_POST['price_original']) ? (float)str_replace(',','.', $_POST['price_original']) : null;
        $badges      = json_encode(array_values(array_filter($_POST['badges'] ?? [])));
        $active      = isset($_POST['active']) ? 1 : 0;
        $featured    = isset($_POST['featured']) ? 1 : 0;
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);

        if (!$name) { $msg = 'El nombre del plato es requerido.'; $msgType = 'error'; }
        else {
            // Upload imagen principal
            $image = $_POST['current_image'] ?? null;
            if (!empty($_FILES['image']['name'])) {
                $uploaded = uploadImage($_FILES['image'], 'menu');
                if ($uploaded) $image = $uploaded;
            }

            if ($id) {
                dbExecute(
                    "UPDATE " . DB_PREFIX . "menu_items SET category_id=?,name=?,description_short=?,description_long=?,price=?,price_original=?,image=?,badges=?,active=?,featured=?,sort_order=? WHERE id=?",
                    [$categoryId,$name,$descShort,$descLong,$price,$priceOrig,$image,$badges,$active,$featured,$sortOrder,$id]
                );
                $msg = "Plato \"$name\" actualizado correctamente.";
            } else {
                dbInsert(
                    "INSERT INTO " . DB_PREFIX . "menu_items (category_id,name,description_short,description_long,price,price_original,image,badges,active,featured,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                    [$categoryId,$name,$descShort,$descLong,$price,$priceOrig,$image,$badges,$active,$featured,$sortOrder]
                );
                $msg = "Plato \"$name\" creado correctamente.";
            }
            $action = 'list';
        }
    }
}

// ── POST: Eliminar plato ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $id   = (int)($_POST['item_id'] ?? 0);
        $item = dbQueryOne("SELECT * FROM " . DB_PREFIX . "menu_items WHERE id = ?", [$id]);
        if ($item) {
            if ($item['image']) deleteImage($item['image']);
            dbExecute("DELETE FROM " . DB_PREFIX . "menu_items WHERE id = ?", [$id]);
            $msg = "Plato eliminado.";
        }
    }
}

// ── POST: Guardar categoría ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $catId   = (int)($_POST['cat_id']   ?? 0);
        $catName = sanitizeText($_POST['cat_name'] ?? '');
        $catIcon = sanitizeText($_POST['cat_icon'] ?? '🍽️');
        $catOrd  = (int)($_POST['cat_order'] ?? 0);
        $catAct  = isset($_POST['cat_active']) ? 1 : 0;

        if (!$catName) { $msg = 'El nombre de la categoría es requerido.'; $msgType = 'error'; }
        else {
            if ($catId) {
                dbExecute("UPDATE " . DB_PREFIX . "menu_categories SET name=?,icon=?,sort_order=?,active=? WHERE id=?", [$catName,$catIcon,$catOrd,$catAct,$catId]);
            } else {
                dbInsert("INSERT INTO " . DB_PREFIX . "menu_categories (name,icon,sort_order,active) VALUES (?,?,?,?)", [$catName,$catIcon,$catOrd,$catAct]);
            }
            $msg = "Categoría guardada.";
        }
    }
}

// ── POST: Eliminar categoría ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    if (!adminVerifyCsrf()) { $msg = 'CSRF inválido.'; $msgType = 'error'; }
    else {
        $catId = (int)($_POST['cat_id'] ?? 0);
        dbExecute("UPDATE " . DB_PREFIX . "menu_items SET category_id = NULL WHERE category_id = ?", [$catId]);
        dbExecute("DELETE FROM " . DB_PREFIX . "menu_categories WHERE id = ?", [$catId]);
        $msg = "Categoría eliminada.";
    }
}

// Obtener datos
$categories = dbQuery("SELECT * FROM " . DB_PREFIX . "menu_categories ORDER BY sort_order ASC");
$editItem   = null;
if ($action === 'edit' && !empty($_GET['id'])) {
    $editItem = dbQueryOne("SELECT * FROM " . DB_PREFIX . "menu_items WHERE id = ?", [(int)$_GET['id']]);
}

// Obtener todos los platos agrupados
$allItems = dbQuery(
    "SELECT mi.*, mc.name as cat_name FROM " . DB_PREFIX . "menu_items mi
     LEFT JOIN " . DB_PREFIX . "menu_categories mc ON mc.id = mi.category_id
     ORDER BY mi.category_id, mi.sort_order ASC"
);

renderAdminLayout('Gestión del Menú', function() use ($categories, $allItems, $action, $editItem, $csrf, $msg, $msgType) {
?>

<?php if ($msg): ?>
<div class="admin-alert admin-alert--<?= e($msgType) ?>" style="margin-bottom:1.25rem;">
    <?= $msgType === 'success' ? '✓' : '⚠' ?> <?= e($msg) ?>
</div>
<?php endif; ?>

<div class="admin-tabs">
    <div class="admin-tab <?= $action !== 'categories' ? 'active' : '' ?>" onclick="switchTab('items')">Platos del Menú</div>
    <div class="admin-tab <?= $action === 'categories' ? 'active' : '' ?>" onclick="switchTab('categories')">Categorías</div>
</div>

<!-- ─── TAB: PLATOS ─── -->
<div id="tabItems" <?= $action === 'categories' ? 'style="display:none"' : '' ?>>

    <!-- Formulario crear/editar plato -->
    <div class="admin-card" style="margin-bottom:1.5rem;">
        <div class="admin-card__header">
            <span class="admin-card__title"><?= $editItem ? 'Editar Plato' : 'Agregar Nuevo Plato' ?></span>
        </div>
        <div class="admin-card__body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="save_item" value="1">
                <input type="hidden" name="item_id" value="<?= $editItem ? $editItem['id'] : 0 ?>">
                <input type="hidden" name="current_image" value="<?= attr($editItem['image'] ?? '') ?>">

                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label>Nombre del Plato *</label>
                        <input type="text" name="name" value="<?= attr($editItem['name'] ?? '') ?>" required placeholder="Ej: Tacos al Pastor">
                    </div>
                    <div class="admin-form-group">
                        <label>Categoría</label>
                        <select name="category_id">
                            <option value="">Sin categoría</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($editItem['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label>Precio (COP) *</label>
                        <input type="number" name="price" value="<?= $editItem['price'] ?? '' ?>" required placeholder="0" min="0" step="500">
                    </div>
                    <div class="admin-form-group">
                        <label>Precio original / tachado (COP)</label>
                        <input type="number" name="price_original" value="<?= $editItem['price_original'] ?? '' ?>" placeholder="Vacío = sin oferta" min="0" step="500">
                    </div>
                    <div class="admin-form-group full-width">
                        <label>Descripción corta (tarjeta)</label>
                        <input type="text" name="description_short" value="<?= attr($editItem['description_short'] ?? '') ?>" placeholder="Máx 120 caracteres" maxlength="200">
                    </div>
                    <div class="admin-form-group full-width">
                        <label>Descripción larga (modal de detalle)</label>
                        <textarea name="description_long" placeholder="Descripción completa del plato, ingredientes, historia…"><?= e($editItem['description_long'] ?? '') ?></textarea>
                    </div>
                    <div class="admin-form-group">
                        <label>Imagen principal</label>
                        <div class="upload-zone" style="padding:1rem;cursor:pointer;" onclick="this.nextElementSibling.click()">
                            <?php if (!empty($editItem['image'])): ?>
                            <img src="<?= uploadUrl($editItem['image']) ?>" style="max-height:80px;margin:0 auto;" alt="imagen actual">
                            <?php else: ?>
                            <div>📷 Clic para subir imagen</div>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="image" accept="image/*" style="display:none" onchange="this.previousElementSibling.innerHTML='✓ '+this.files[0].name">
                        <p class="hint">JPG, PNG o WebP. Máx 5MB.</p>
                    </div>
                    <div class="admin-form-group">
                        <label>Badges</label>
                        <?php
                        $currentBadges = json_decode($editItem['badges'] ?? '[]', true) ?: [];
                        $badgeOpts = ['popular'=>'Popular','new'=>'Nuevo','sin-gluten'=>'Sin Gluten','vegetariano'=>'Vegetariano','picante'=>'Picante 🌶'];
                        foreach ($badgeOpts as $bv => $bl):
                        ?>
                        <label style="display:flex;align-items:center;gap:0.5rem;font-weight:400;margin-bottom:0.3rem;cursor:pointer;">
                            <input type="checkbox" name="badges[]" value="<?= $bv ?>" <?= in_array($bv, $currentBadges) ? 'checked' : '' ?>>
                            <?= $bl ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="admin-form-group">
                        <label>Opciones</label>
                        <label class="toggle-switch" style="margin-bottom:0.75rem;">
                            <input type="checkbox" name="active" <?= ($editItem['active'] ?? 1) ? 'checked' : '' ?>>
                            <div class="toggle-switch__track"></div>
                            <span class="toggle-switch__label">Plato activo (visible en el menú)</span>
                        </label>
                        <label class="toggle-switch">
                            <input type="checkbox" name="featured" <?= ($editItem['featured'] ?? 0) ? 'checked' : '' ?>>
                            <div class="toggle-switch__track"></div>
                            <span class="toggle-switch__label">Destacado en la página de inicio</span>
                        </label>
                    </div>
                    <div class="admin-form-group">
                        <label>Orden de aparición</label>
                        <input type="number" name="sort_order" value="<?= $editItem['sort_order'] ?? 0 ?>" min="0">
                    </div>
                </div>

                <div style="display:flex;gap:0.75rem;margin-top:1rem;">
                    <button type="submit" class="btn-admin btn-admin--primary">
                        <?= $editItem ? '✓ Guardar Cambios' : '+ Crear Plato' ?>
                    </button>
                    <?php if ($editItem): ?>
                    <a href="<?= ADMIN_URL ?>/menu.php" class="btn-admin btn-admin--secondary">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de platos -->
    <div class="admin-table-card">
        <div class="admin-table-card__header">
            <span class="admin-table-card__title">Platos (<?= count($allItems) ?>)</span>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Imagen</th><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Badges</th><th>Estado</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allItems)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:2rem;color:#9ca3af;">No hay platos. Agrega el primero arriba.</td></tr>
                    <?php else: ?>
                    <?php foreach ($allItems as $item):
                        $badges = json_decode($item['badges'] ?? '[]', true) ?: [];
                        $imgUrl = $item['image'] ? (str_starts_with($item['image'],'assets/') ? SITE_URL.'/'.$item['image'] : uploadUrl($item['image'])) : ASSETS_URL.'/images/food/placeholder.svg';
                    ?>
                    <tr>
                        <td><img src="<?= e($imgUrl) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;"></td>
                        <td>
                            <div style="font-weight:600;"><?= e($item['name']) ?></div>
                            <div style="font-size:0.75rem;color:#9ca3af;"><?= e(truncate($item['description_short'] ?? '', 60)) ?></div>
                        </td>
                        <td><?= e($item['cat_name'] ?? '—') ?></td>
                        <td style="font-weight:600;">$<?= number_format($item['price'],0,',','.') ?></td>
                        <td>
                            <?php foreach ($badges as $b): ?>
                            <span class="badge badge--<?= $b === 'popular' ? 'popular' : ($b === 'new' ? 'new' : ($b === 'sin-gluten' ? 'gluten' : ($b === 'vegetariano' ? 'veggie' : 'spicy'))) ?>" style="font-size:0.65rem;"><?= e($b) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <span class="status-badge status-badge--<?= $item['active'] ? 'active' : 'inactive' ?>">
                                <?= $item['active'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                            <?php if ($item['featured']): ?>
                            <span class="badge badge--popular" style="font-size:0.65rem;margin-left:4px;">★ Destacado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:0.4rem;">
                                <a href="?action=edit&id=<?= $item['id'] ?>" class="action-btn action-btn--edit" title="Editar">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="delete_item" value="1">
                                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="action-btn action-btn--delete" title="Eliminar"
                                            data-confirm="¿Eliminar el plato &quot;<?= attr($item['name']) ?>&quot;?">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ─── TAB: CATEGORÍAS ─── -->
<div id="tabCategories" <?= $action !== 'categories' ? 'style="display:none"' : '' ?>>
    <div class="admin-card" style="margin-bottom:1.5rem;">
        <div class="admin-card__header"><span class="admin-card__title">Agregar / Editar Categoría</span></div>
        <div class="admin-card__body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="save_category" value="1">
                <input type="hidden" name="cat_id" value="0">
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label>Nombre *</label>
                        <input type="text" name="cat_name" placeholder="Ej: Antojitos" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Emoji / Ícono</label>
                        <input type="text" name="cat_icon" value="🍽️" placeholder="🌮">
                    </div>
                    <div class="admin-form-group">
                        <label>Orden</label>
                        <input type="number" name="cat_order" value="0" min="0">
                    </div>
                    <div class="admin-form-group" style="align-self:end;">
                        <label class="toggle-switch">
                            <input type="checkbox" name="cat_active" checked>
                            <div class="toggle-switch__track"></div>
                            <span class="toggle-switch__label">Activa</span>
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn-admin btn-admin--primary" style="margin-top:1rem;">+ Guardar Categoría</button>
            </form>
        </div>
    </div>

    <div class="admin-table-card">
        <div class="admin-table-card__header"><span class="admin-table-card__title">Categorías (<?= count($categories) ?>)</span></div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead><tr><th>Icono</th><th>Nombre</th><th>Orden</th><th>Estado</th><th>Platos</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $cat):
                        $count = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "menu_items WHERE category_id = ?", [$cat['id']]);
                    ?>
                    <tr>
                        <td style="font-size:1.5rem;"><?= e($cat['icon']) ?></td>
                        <td style="font-weight:600;"><?= e($cat['name']) ?></td>
                        <td><?= $cat['sort_order'] ?></td>
                        <td><span class="status-badge status-badge--<?= $cat['active'] ? 'active' : 'inactive' ?>"><?= $cat['active'] ? 'Activa' : 'Inactiva' ?></span></td>
                        <td><?= (int)($count['c'] ?? 0) ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="delete_category" value="1">
                                <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="action-btn action-btn--delete" title="Eliminar"
                                        data-confirm="¿Eliminar la categoría &quot;<?= attr($cat['name']) ?>&quot;?">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchTab(tab) {
    document.getElementById('tabItems').style.display      = tab === 'items'      ? '' : 'none';
    document.getElementById('tabCategories').style.display = tab === 'categories' ? '' : 'none';
    document.querySelectorAll('.admin-tab').forEach((t,i) => t.classList.toggle('active', (tab==='items'&&i===0)||(tab==='categories'&&i===1)));
}
</script>

<?php }, 'menu'); ?>
