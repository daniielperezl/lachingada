<?php
/**
 * La Chingada - Landing Page principal
 */
require_once __DIR__ . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';
require_once SITE_PATH . '/includes/seo.php';

// Obtener datos de secciones desde la BD
$heroTitle    = getSetting('hero_title',    'La Chingada');
$heroSubtitle = getSetting('hero_subtitle', 'Auténtica Cocina Mexicana en el corazón de Cartagena');
$heroCtaText  = getSetting('hero_cta_text', 'Reservar Mesa');
$heroBg       = getSetting('hero_bg', '');
$heroBgUrl    = $heroBg ? uploadUrl($heroBg) : ASSETS_URL . '/images/hero-bg.svg';

$historiaTitle= getSetting('historia_title', 'Nuestra Historia');
$historiaText1= getSetting('historia_text1', 'La Chingada nació del amor por la cocina mexicana auténtica y del sueño de llevar los sabores más vibrantes de México al corazón de Cartagena de Indias. Fundada en 2018 por la familia Reyes, migrantes jaliscienses enamorados de Colombia, nuestra cocina es un puente entre dos culturas igualmente apasionadas por el buen comer.');
$historiaText2= getSetting('historia_text2', 'Cada receta es un homenaje a las abuelas, a los mercados de Oaxaca, Puebla y la Ciudad de México. Usamos ingredientes importados directamente de México y los mejores productos locales para crear una experiencia gastronómica única, donde la tradición se encuentra con el sabor caribeño.');
$historiaImg  = getSetting('historia_img', '');
$historiaImgUrl = $historiaImg ? uploadUrl($historiaImg) : ASSETS_URL . '/images/historia.svg';

// Platos destacados
$featuredItems = dbQuery(
    "SELECT mi.*, mc.name as category_name
     FROM " . DB_PREFIX . "menu_items mi
     LEFT JOIN " . DB_PREFIX . "menu_categories mc ON mc.id = mi.category_id
     WHERE mi.featured = 1 AND mi.active = 1
     ORDER BY mi.sort_order ASC
     LIMIT 6"
);

// Galería
$galleryItems = dbQuery(
    "SELECT * FROM " . DB_PREFIX . "gallery WHERE active = 1 ORDER BY sort_order ASC LIMIT 8"
);

// Testimonios
$testimonials = dbQuery(
    "SELECT * FROM " . DB_PREFIX . "testimonials WHERE active = 1 ORDER BY sort_order ASC LIMIT 6"
);

$siteName   = getSetting('site_name', 'La Chingada');
$mapsUrl    = getSetting('maps_embed_url', '');
$phone      = getSetting('phone', '');
$address    = getSetting('address', '');
$schedule   = getSetting('schedule', '');

include SITE_PATH . '/includes/header.php';
?>

<!-- ═══════════════════════════════════════
     HERO SECTION
     ═══════════════════════════════════════ -->
<section class="hero" id="inicio">
    <div class="hero__bg">
        <img src="<?= e($heroBgUrl) ?>" alt="<?= e($siteName) ?>" loading="eager">
    </div>
    <div class="hero__overlay"></div>

    <div class="hero__content">
        <span class="hero__pretitle reveal">Cartagena, Colombia</span>
        <h1 class="hero__title reveal reveal-delay-1">
            <?= e($heroTitle) ?>
            <span><?= e(getSetting('hero_subtitle_accent', 'Sabor que te enamora')) ?></span>
        </h1>
        <p class="hero__subtitle reveal reveal-delay-2"><?= e($heroSubtitle) ?></p>
        <div class="hero__ctas reveal reveal-delay-3">
            <a href="<?= SITE_URL ?>/reservas" class="btn btn--primary btn--lg"><?= e($heroCtaText) ?></a>
            <a href="<?= SITE_URL ?>/menu" class="btn btn--outline-white btn--lg">Ver Menú</a>
        </div>
    </div>

    <!-- Scroll indicator -->
    <div class="hero__scroll" aria-hidden="true">
        <span>Descubre más</span>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="white"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>
    </div>
</section>

<!-- ═══════════════════════════════════════
     NUESTRA HISTORIA
     ═══════════════════════════════════════ -->
<section class="section historia" id="historia">
    <div class="container">
        <div class="historia__grid">

            <div class="historia__image reveal reveal--left">
                <img src="<?= e($historiaImgUrl) ?>" alt="Nuestra historia - <?= e($siteName) ?>" loading="lazy">
                <div class="historia__image-badge">
                    <strong>+5</strong>
                    <span>años de sabor</span>
                </div>
            </div>

            <div class="historia__content reveal reveal--right">
                <div class="section__header">
                    <span class="hero__pretitle" style="padding-left:0;border:none;background:none;color:var(--color-secondary);font-size:0.8rem;letter-spacing:0.2em;">NUESTRA HISTORIA</span>
                    <div class="section__divider">
                        <span class="section__divider-icon">🌶</span>
                    </div>
                    <h2><?= e($historiaTitle) ?></h2>
                </div>

                <p class="historia__text"><?= e($historiaText1) ?></p>
                <p class="historia__text"><?= e($historiaText2) ?></p>

                <div class="historia__stats">
                    <div class="historia__stat">
                        <strong data-counter="5">0</strong>
                        <span>Años de sabor</span>
                    </div>
                    <div class="historia__stat">
                        <strong data-counter="15">0</strong>
                        <span>Platillos únicos</span>
                    </div>
                    <div class="historia__stat">
                        <strong data-counter="10000">0</strong>
                        <span>Clientes felices</span>
                    </div>
                </div>

                <div style="margin-top:2rem;">
                    <a href="<?= SITE_URL ?>/menu" class="btn btn--secondary">Conoce nuestro menú</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════
     DESTACADOS DEL MENÚ
     ═══════════════════════════════════════ -->
<?php if (!empty($featuredItems)): ?>
<section class="section destacados" id="menu-destacado">
    <div class="container">
        <div class="section__header reveal">
            <span class="hero__pretitle" style="padding-left:0;border:none;background:none;color:var(--color-secondary);font-size:0.8rem;letter-spacing:0.2em;">NUESTROS PLATOS</span>
            <div class="section__divider"><span class="section__divider-icon">🌮</span></div>
            <h2><?= e(getSetting('menu_section_title', 'Sabores que enamoran')) ?></h2>
            <p><?= e(getSetting('menu_section_subtitle', 'Descubre nuestra selección de platillos más queridos, preparados con ingredientes auténticos y mucho amor.')) ?></p>
        </div>

        <div class="menu-grid">
            <?php foreach ($featuredItems as $i => $item):
                $badges = json_decode($item['badges'] ?? '[]', true) ?: [];
                $imgUrl = $item['image'] ? (str_starts_with($item['image'], 'assets/') ? SITE_URL . '/' . $item['image'] : uploadUrl($item['image'])) : ASSETS_URL . '/images/food/placeholder.svg';
            ?>
            <article class="menu-card reveal reveal-delay-<?= ($i % 3) + 1 ?>"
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
                        <?php foreach ($badges as $badge):
                            $classes = ['popular'=>'badge--popular','new'=>'badge--new','sin-gluten'=>'badge--gluten','vegetariano'=>'badge--veggie','picante'=>'badge--spicy'];
                            $labels  = ['popular'=>'Popular','new'=>'Nuevo','sin-gluten'=>'Sin Gluten','vegetariano'=>'Veggie','picante'=>'🌶 Picante'];
                        ?>
                        <span class="badge <?= e($classes[$badge] ?? '') ?>"><?= e($labels[$badge] ?? $badge) ?></span>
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
                        </div>
                        <button class="btn btn--outline menu-card__btn" aria-label="Ver detalle de <?= e($item['name']) ?>">Ver más</button>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <div class="text-center" style="margin-top:2.5rem;">
            <a href="<?= SITE_URL ?>/menu" class="btn btn--primary btn--lg">Ver Menú Completo</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Modal detalle plato -->
<div id="dishModal" hidden style="display:none" role="dialog" aria-modal="true" aria-labelledby="modalTitle"
     class="modal-overlay" onclick="if(event.target===this) closeDishModal()">
    <div class="modal-content" style="position:relative">
        <button class="modal-close" onclick="closeDishModal()" aria-label="Cerrar">✕</button>
        <img class="modal-image" src="" alt="">
        <div class="modal-body">
            <div class="modal-badges" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:0.75rem;"></div>
            <h2 class="modal-title" id="modalTitle" style="margin-bottom:0.5rem;"></h2>
            <p class="modal-price" style="font-family:var(--font-display);font-size:1.6rem;font-weight:700;color:var(--color-primary);margin-bottom:1rem;"></p>
            <p class="modal-desc" style="color:#6b7280;line-height:1.7;margin-bottom:1.5rem;"></p>
            <a href="<?= SITE_URL ?>/reservas" class="btn btn--primary" style="width:100%;justify-content:center">Reservar una mesa</a>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════
     GALERÍA
     ═══════════════════════════════════════ -->
<?php if (!empty($galleryItems)): ?>
<section class="section galeria" id="galeria">
    <div class="container">
        <div class="section__header reveal">
            <span class="hero__pretitle" style="padding-left:0;border:none;background:none;color:var(--color-secondary);font-size:0.8rem;letter-spacing:0.2em;">NUESTRA GALERÍA</span>
            <div class="section__divider"><span class="section__divider-icon">📸</span></div>
            <h2 style="color:white;"><?= e(getSetting('gallery_title', 'Momentos que saben a México')) ?></h2>
            <p><?= e(getSetting('gallery_subtitle', 'Cada imagen cuenta una historia de sabor, cultura y amor por la cocina mexicana.')) ?></p>
        </div>

        <div class="galeria-grid reveal" id="galeriaGrid">
            <?php foreach ($galleryItems as $gItem):
                $gUrl = $gItem['image'] ? (str_starts_with($gItem['image'], 'assets/') ? SITE_URL . '/' . $gItem['image'] : uploadUrl($gItem['image'])) : ASSETS_URL . '/images/gallery/g1.svg';
            ?>
            <div class="galeria-item">
                <img src="<?= e($gUrl) ?>" alt="<?= e($gItem['title'] ?? 'Galería La Chingada') ?>"
                     data-full="<?= e($gUrl) ?>" loading="lazy">
                <div class="galeria-item__overlay">
                    <svg width="32" height="32" fill="white" viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Lightbox -->
        <div id="lightbox" class="lightbox" style="display:none">
            <button class="lightbox__close" aria-label="Cerrar">✕</button>
            <img class="lightbox__img" src="" alt="Galería">
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════
     TESTIMONIOS
     ═══════════════════════════════════════ -->
<?php if (!empty($testimonials)): ?>
<section class="section testimonios" id="testimonios">
    <div class="container">
        <div class="section__header reveal">
            <span class="hero__pretitle" style="padding-left:0;border:none;background:none;color:var(--color-secondary);font-size:0.8rem;letter-spacing:0.2em;">LO QUE DICEN</span>
            <div class="section__divider"><span class="section__divider-icon">⭐</span></div>
            <h2><?= e(getSetting('testimonios_title', 'Nuestros Comensales Opinan')) ?></h2>
            <p>Las experiencias de quienes ya vivieron la magia de La Chingada.</p>
        </div>

        <div class="testimonios-grid">
            <?php foreach ($testimonials as $i => $t): ?>
            <article class="testimonio-card reveal reveal-delay-<?= ($i % 3) + 1 ?>">
                <div class="stars">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $s <= (int)$t['rating'] ? 'currentColor' : '#e5e7eb' ?>"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                    <?php endfor; ?>
                </div>
                <div class="testimonio-card__quote">&ldquo;</div>
                <p class="testimonio-card__text"><?= e($t['text']) ?></p>
                <div class="testimonio-card__author">
                    <div class="testimonio-card__avatar"><?= mb_strtoupper(mb_substr($t['name'], 0, 1)) ?></div>
                    <div>
                        <div class="testimonio-card__name"><?= e($t['name']) ?></div>
                        <div class="testimonio-card__source">via <?= e($t['source'] ?? 'Google') ?></div>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════
     HORARIOS Y UBICACIÓN
     ═══════════════════════════════════════ -->
<section class="section ubicacion" id="ubicacion">
    <div class="container">
        <div class="section__header reveal">
            <span class="hero__pretitle" style="padding-left:0;border:none;background:none;color:var(--color-secondary);font-size:0.8rem;letter-spacing:0.2em;">ENCUÉNTRANOS</span>
            <div class="section__divider"><span class="section__divider-icon">📍</span></div>
            <h2>¿Dónde Estamos?</h2>
        </div>

        <div class="ubicacion__grid">
            <div class="reveal reveal--left">
                <div class="ubicacion__item">
                    <div class="ubicacion__icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    </div>
                    <div>
                        <h4>Dirección</h4>
                        <p><?= e($address) ?></p>
                    </div>
                </div>
                <div class="ubicacion__item">
                    <div class="ubicacion__icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm.01 18c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
                    </div>
                    <div>
                        <h4>Horarios</h4>
                        <?php foreach (explode('|', $schedule) as $sch): ?>
                        <p><?= e(trim($sch)) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="ubicacion__item">
                    <div class="ubicacion__icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                    </div>
                    <div>
                        <h4>Teléfono</h4>
                        <p><a href="tel:<?= e(preg_replace('/[^0-9+]/','',$phone)) ?>"><?= e($phone) ?></a></p>
                    </div>
                </div>

                <a href="<?= SITE_URL ?>/reservas" class="btn btn--primary btn--lg" style="margin-top:1rem;">Hacer una Reserva</a>
            </div>

            <div class="ubicacion__map reveal reveal--right">
                <?php if ($mapsUrl): ?>
                <iframe src="<?= e($mapsUrl) ?>" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Mapa La Chingada"></iframe>
                <?php else: ?>
                <div style="display:flex;align-items:center;justify-content:center;height:100%;background:#f3f4f6;border-radius:var(--radius-lg);">
                    <p style="color:#9ca3af;text-align:center;padding:2rem;">Mapa no configurado.<br><small>Configura la URL del mapa en el panel admin.</small></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- CTA Final -->
<section style="background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-secondary) 100%);padding:4rem 0;text-align:center;">
    <div class="container reveal">
        <h2 style="color:white;font-size:clamp(1.75rem,4vw,2.5rem);margin-bottom:1rem;"><?= e(getSetting('cta_title','¿Listo para vivir la experiencia?')) ?></h2>
        <p style="color:rgba(255,255,255,0.85);font-size:1.1rem;margin-bottom:2rem;max-width:500px;margin-inline:auto;"><?= e(getSetting('cta_subtitle','Reserva tu mesa ahora y disfruta de la auténtica cocina mexicana.')) ?></p>
        <a href="<?= SITE_URL ?>/reservas" class="btn btn--outline-white btn--lg">Reservar Mesa Ahora</a>
    </div>
</section>

<!-- Botón scroll top -->
<button id="scrollTop" class="scroll-top" aria-label="Volver arriba">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>
</button>

<?php include SITE_PATH . '/includes/footer.php'; ?>
