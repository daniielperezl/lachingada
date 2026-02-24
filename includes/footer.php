<?php
/**
 * La Chingada - Footer Global
 * Se incluye en todas las páginas públicas
 */

$siteName    = getSetting('site_name', 'La Chingada');
$slogan      = getSetting('slogan', 'Auténtica Cocina Mexicana');
$address     = getSetting('address', 'Cartagena de Indias, Colombia');
$phone       = getSetting('phone', '');
$email       = getSetting('contact_email', '');
$instagram   = getSetting('social_instagram', '');
$facebook    = getSetting('social_facebook', '');
$tiktok      = getSetting('social_tiktok', '');
$whatsapp    = getSetting('whatsapp_number', '573001234567');
$waMsgFooter = getSetting('whatsapp_message', '¡Hola! Me gustaría hacer una reserva en La Chingada.');
$schedule    = getSetting('schedule', 'Lunes a Jueves: 12pm - 10pm | Viernes y Sábado: 12pm - 11pm | Domingo: 12pm - 9pm');
$year        = date('Y');
?>

<!-- ========================================
     FOOTER
     ======================================== -->
<footer class="footer">
    <!-- Decorativo papel picado -->
    <div class="papel-picado" aria-hidden="true">
        <div class="papel-picado__strip">
            <?php for ($i = 0; $i < 20; $i++): ?>
            <div class="papel-picado__flag" style="--index:<?= $i ?>"></div>
            <?php endfor; ?>
        </div>
    </div>

    <div class="footer__main">
        <div class="container">
            <div class="footer__grid">

                <!-- Columna 1: Logo + descripción -->
                <div class="footer__brand">
                    <a href="<?= SITE_URL ?>/" class="footer__logo-link">
                        <img src="<?= e(getSetting('logo', '') ? uploadUrl(getSetting('logo')) : ASSETS_URL . '/images/logo.svg') ?>"
                             alt="<?= e($siteName) ?>" height="70">
                    </a>
                    <p class="footer__tagline"><?= e($slogan) ?></p>
                    <p class="footer__description"><?= e(getSetting('site_description', 'Sabores auténticos de México en el corazón de Cartagena, Colombia.')) ?></p>

                    <!-- Redes sociales -->
                    <div class="footer__social">
                        <?php if ($instagram): ?>
                        <a href="<?= e($instagram) ?>" target="_blank" rel="noopener" aria-label="Instagram" class="footer__social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if ($facebook): ?>
                        <a href="<?= e($facebook) ?>" target="_blank" rel="noopener" aria-label="Facebook" class="footer__social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if ($tiktok): ?>
                        <a href="<?= e($tiktok) ?>" target="_blank" rel="noopener" aria-label="TikTok" class="footer__social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if ($whatsapp): ?>
                        <a href="<?= e(whatsappLink()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" class="footer__social-link footer__social-link--wa">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Columna 2: Navegación -->
                <div class="footer__nav">
                    <h3 class="footer__heading">Navegación</h3>
                    <ul>
                        <li><a href="<?= SITE_URL ?>/">Inicio</a></li>
                        <li><a href="<?= SITE_URL ?>/menu">Nuestro Menú</a></li>
                        <li><a href="<?= SITE_URL ?>/reservas">Reservar Mesa</a></li>
                        <li><a href="<?= SITE_URL ?>/contacto">Contacto</a></li>
                    </ul>
                </div>

                <!-- Columna 3: Horarios -->
                <div class="footer__schedule">
                    <h3 class="footer__heading">Horarios</h3>
                    <div class="footer__hours">
                        <?php
                        $scheduleLines = explode('|', $schedule);
                        foreach ($scheduleLines as $line):
                            $line = trim($line);
                            if ($line):
                        ?>
                        <div class="footer__hours-row">
                            <?php
                            $parts = explode(':', $line, 2);
                            if (count($parts) === 2):
                            ?>
                            <span class="footer__hours-day"><?= e(trim($parts[0])) ?></span>
                            <span class="footer__hours-time"><?= e(':' . trim($parts[1])) ?></span>
                            <?php else: ?>
                            <span><?= e($line) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>

                <!-- Columna 4: Contacto -->
                <div class="footer__contact">
                    <h3 class="footer__heading">Contacto</h3>
                    <ul class="footer__contact-list">
                        <?php if ($address): ?>
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                            <span><?= e($address) ?></span>
                        </li>
                        <?php endif; ?>
                        <?php if ($phone): ?>
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a>
                        </li>
                        <?php endif; ?>
                        <?php if ($email): ?>
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                            <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

            </div><!-- /footer__grid -->
        </div><!-- /container -->
    </div><!-- /footer__main -->

    <!-- Footer bottom -->
    <div class="footer__bottom">
        <div class="container">
            <p>&copy; <?= $year ?> <?= e($siteName) ?>. Todos los derechos reservados. Hecho con ❤️ en Cartagena, Colombia.</p>
        </div>
    </div>
</footer>
<!-- FIN FOOTER -->

<!-- ========================================
     BOTÓN FLOTANTE WHATSAPP
     ======================================== -->
<?php if ($whatsapp): ?>
<a href="<?= e(whatsappLink()) ?>"
   class="whatsapp-fab"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chatea por WhatsApp"
   title="¡Escríbenos por WhatsApp!">
    <svg viewBox="0 0 24 24" fill="currentColor" width="28" height="28" aria-hidden="true">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
    </svg>
    <span class="whatsapp-fab__tooltip">¡Escríbenos!</span>
</a>
<?php endif; ?>

<!-- JavaScript Principal -->
<script src="<?= ASSETS_URL ?>/js/main.js?v=<?= APP_VERSION ?>"></script>

<?php renderBodyScripts(); ?>
</body>
</html>
