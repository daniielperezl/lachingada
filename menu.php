<?php
/**
 * La Chingada - Página de Menú Interactivo
 */
require_once __DIR__ . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';
require_once SITE_PATH . '/includes/seo.php';

// Categorías activas
$categories = dbQuery(
    "SELECT * FROM " . DB_PREFIX . "menu_categories WHERE active = 1 ORDER BY sort_order ASC"
);

// Todos los platos activos
$allItems = dbQuery(
    "SELECT mi.*, mc.name as cat_name
     FROM " . DB_PREFIX . "menu_items mi
     LEFT JOIN " . DB_PREFIX . "menu_categories mc ON mc.id = mi.category_id
     WHERE mi.active = 1
     ORDER BY mi.category_id ASC, mi.sort_order ASC"
);

// Agrupar platos por categoría
$itemsByCategory = [];
foreach ($allItems as $item) {
    $itemsByCategory[$item['category_id']][] = $item;
}

include SITE_PATH . '/includes/header.php';
?>

<!-- Hero del menú -->
<div class="menu-page-hero">
    <h1 class="reveal">Nuestro Menú</h1>
    <p class="reveal reveal-delay-1">Cocina mexicana auténtica · Precios en pesos colombianos (COP)</p>
</div>

<!-- Filtros sticky -->
<div class="menu-filters">
    <div class="container">
        <div class="menu-filters__inner">
            <!-- Búsqueda -->
            <div class="menu-search">
                <svg class="menu-search__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input type="text" id="menuSearch" placeholder="Buscar platillo…" aria-label="Buscar en el menú">
            </div>
            <!-- Categorías -->
            <div class="menu-categories" role="tablist">
                <button class="menu-cat-btn active" data-cat="all" role="tab" aria-selected="true">Todos</button>
                <?php foreach ($categories as $cat): ?>
                <button class="menu-cat-btn" data-cat="<?= e($cat['id']) ?>" role="tab" aria-selected="false">
                    <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Menú -->
<main id="menuPage" class="section" style="background:var(--color-cream);padding-top:2rem;">
    <div class="container">

        <!-- Sin resultados -->
        <div id="noResults" style="display:none;text-align:center;padding:4rem 0;">
            <p style="font-size:3rem;margin-bottom:1rem;">🔍</p>
            <h3>No encontramos ese platillo</h3>
            <p style="color:var(--color-gray);">Intenta con otro término de búsqueda.</p>
        </div>

        <?php foreach ($categories as $cat):
            $items = $itemsByCategory[$cat['id']] ?? [];
            if (empty($items)) continue;
        ?>
        <section class="menu-section" data-section="<?= e($cat['id']) ?>">
            <h2 class="menu-section__title"><?= e($cat['icon']) ?> <?= e($cat['name']) ?></h2>

            <div class="menu-items-grid">
                <?php foreach ($items as $item):
                    $badges  = json_decode($item['badges'] ?? '[]', true) ?: [];
                    $imgUrl  = $item['image']
                        ? (str_starts_with($item['image'], 'assets/') ? SITE_URL . '/' . $item['image'] : uploadUrl($item['image']))
                        : ASSETS_URL . '/images/food/placeholder.svg';
                    $badgeLabels = ['popular'=>'Popular','new'=>'Nuevo','sin-gluten'=>'Sin Gluten','vegetariano'=>'Veggie','picante'=>'🌶'];
                    $badgeClass  = ['popular'=>'badge--popular','new'=>'badge--new','sin-gluten'=>'badge--gluten','vegetariano'=>'badge--veggie','picante'=>'badge--spicy'];
                ?>
                <article class="menu-card menu-item-card"
                         data-category="<?= e($item['category_id']) ?>"
                         data-name="<?= attr($item['name']) ?>"
                         data-desc="<?= attr($item['description_short']) ?>"
                         data-badges="<?= attr(implode(' ', $badges)) ?>"
                         onclick="openDishModal(<?= htmlspecialchars(json_encode([
                             'name'        => $item['name'],
                             'price'       => '$' . number_format($item['price'], 0, ',', '.') . ' COP',
                             'description' => $item['description_long'] ?: $item['description_short'],
                             'image'       => $imgUrl,
                             'badges'      => $badges,
                         ]), ENT_QUOTES) ?>)">

                    <div class="menu-card__image">
                        <img src="<?= e($imgUrl) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                        <?php if (!empty($badges)): ?>
                        <div class="menu-card__badges">
                            <?php foreach ($badges as $b): ?>
                            <span class="badge <?= e($badgeClass[$b] ?? '') ?>"><?= e($badgeLabels[$b] ?? $b) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="menu-card__body">
                        <h3 class="menu-card__name"><?= e($item['name']) ?></h3>
                        <p class="menu-card__desc"><?= e($item['description_short']) ?></p>
                        <div class="menu-card__footer">
                            <div>
                                <span class="menu-card__price">$<?= number_format($item['price'], 0, ',', '.') ?></span>
                                <?php if ($item['price_original']): ?>
                                <span class="menu-card__price-old">$<?= number_format($item['price_original'], 0, ',', '.') ?></span>
                                <?php endif; ?>
                                <small style="color:var(--color-gray);font-size:0.72rem;display:block;">COP</small>
                            </div>
                            <button class="btn btn--outline menu-card__btn" aria-label="Ver detalle">Ver más</button>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>

    </div>
</main>

<!-- Modal detalle plato -->
<div id="dishModal" hidden style="display:none" role="dialog" aria-modal="true"
     class="modal-overlay" onclick="if(event.target===this) closeDishModal()">
    <div class="modal-content" style="position:relative">
        <button class="modal-close" onclick="closeDishModal()" aria-label="Cerrar">✕</button>
        <img class="modal-image" src="" alt="">
        <div class="modal-body">
            <div class="modal-badges" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:0.75rem;"></div>
            <h2 class="modal-title" style="margin-bottom:0.5rem;"></h2>
            <p class="modal-price" style="font-family:var(--font-display);font-size:1.6rem;font-weight:700;color:var(--color-primary);margin-bottom:1rem;"></p>
            <p class="modal-desc" style="color:#6b7280;line-height:1.7;margin-bottom:1.5rem;"></p>
            <a href="<?= SITE_URL ?>/reservas" class="btn btn--primary" style="width:100%;justify-content:center">Reservar una mesa</a>
        </div>
    </div>
</div>

<!-- CTA Reservas -->
<section style="background:linear-gradient(135deg,var(--color-primary),var(--color-secondary));padding:3.5rem 0;text-align:center;">
    <div class="container">
        <h2 style="color:white;margin-bottom:0.75rem;">¿Algo te llamó la atención?</h2>
        <p style="color:rgba(255,255,255,0.85);margin-bottom:1.75rem;">Reserva tu mesa y disfruta estos sabores en el mejor ambiente.</p>
        <a href="<?= SITE_URL ?>/reservas" class="btn btn--outline-white btn--lg">Hacer una Reserva</a>
    </div>
</section>

<button id="scrollTop" class="scroll-top">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>
</button>

<?php include SITE_PATH . '/includes/footer.php'; ?>
