<?php
/**
 * La Chingada - Página de Reservas
 */
require_once __DIR__ . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';
require_once SITE_PATH . '/includes/seo.php';

startSecureSession();
$csrf = csrfToken();

$success = false;
$error   = '';

// Franjas horarias disponibles
$slots = dbQuery(
    "SELECT time FROM " . DB_PREFIX . "reservation_slots WHERE active = 1 ORDER BY time ASC"
);

// Obtener días cerrados
$closedDays = dbQuery("SELECT date FROM " . DB_PREFIX . "closed_days");
$closedDatesJson = json_encode(array_column($closedDays, 'date'));

// Ocasiones especiales
$ocasiones = ['cumpleaños','aniversario','cena romántica','reunión de negocios','celebración','otra'];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['reservar'])) {
    if (!verifyCsrf()) {
        $error = 'Token de seguridad inválido. Por favor recarga la página.';
    } else {
        $name      = sanitizeText($_POST['name']     ?? '');
        $email     = sanitizeEmail($_POST['email']   ?? '');
        $phone     = sanitizeText($_POST['phone']    ?? '');
        $date      = sanitizeText($_POST['fecha']    ?? '');
        $time      = sanitizeText($_POST['hora']     ?? '');
        $guests    = (int)($_POST['personas']        ?? 2);
        $occasion  = sanitizeText($_POST['ocasion']  ?? '');
        $comments  = sanitizeText($_POST['comentarios'] ?? '');

        // Validaciones
        $errs = [];
        if (!$name)  $errs[] = 'El nombre es requerido.';
        if (!$email) $errs[] = 'El email es inválido.';
        if (!$phone) $errs[] = 'El teléfono es requerido.';
        if (!$date || !strtotime($date)) $errs[] = 'La fecha es inválida.';
        if (strtotime($date) < strtotime('today')) $errs[] = 'La fecha no puede ser en el pasado.';
        if (!$time)  $errs[] = 'La hora es requerida.';
        if ($guests < 1 || $guests > 20) $errs[] = 'Número de personas entre 1 y 20.';

        // Verificar día cerrado
        if (!$errs) {
            $closedCheck = dbQueryOne(
                "SELECT id FROM " . DB_PREFIX . "closed_days WHERE date = ?", [$date]
            );
            if ($closedCheck) $errs[] = 'Lo sentimos, ese día el restaurante está cerrado.';
        }

        if (!$errs) {
            try {
                $id = dbInsert(
                    "INSERT INTO " . DB_PREFIX . "reservations (name, email, phone, date, time, guests, occasion, comments, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
                    [$name, $email, $phone, $date, $time, $guests, $occasion, $comments]
                );

                // Email al cliente
                $clientContent = "
                    <h2>¡Reserva Recibida! 🎉</h2>
                    <p>Hola <strong>" . htmlspecialchars($name) . "</strong>, hemos recibido tu solicitud de reserva en <strong>" . getSetting('site_name','La Chingada') . "</strong>.</p>
                    <div class='info-box'>
                        <p><strong>📅 Fecha:</strong> " . date('d/m/Y', strtotime($date)) . "</p>
                        <p><strong>⏰ Hora:</strong> " . substr($time, 0, 5) . "</p>
                        <p><strong>👥 Personas:</strong> $guests</p>
                        " . ($occasion ? "<p><strong>🎊 Ocasión:</strong> " . htmlspecialchars($occasion) . "</p>" : '') . "
                    </div>
                    <p>Te confirmaremos tu reserva a la brevedad. Si tienes preguntas, no dudes en contactarnos.</p>
                    <a href='" . SITE_URL . "' class='btn'>Visitar nuestro sitio</a>
                ";
                sendEmail($email, 'Reserva recibida - ' . getSetting('site_name','La Chingada'), emailTemplate('Reserva Recibida', $clientContent), $name);

                // Email al restaurante
                $adminEmail   = getSetting('contact_email', '');
                $adminContent = "
                    <h2>Nueva Reserva #$id</h2>
                    <div class='info-box'>
                        <p><strong>👤 Nombre:</strong> " . htmlspecialchars($name) . "</p>
                        <p><strong>📧 Email:</strong> " . htmlspecialchars($email) . "</p>
                        <p><strong>📱 Teléfono:</strong> " . htmlspecialchars($phone) . "</p>
                        <p><strong>📅 Fecha:</strong> " . date('d/m/Y', strtotime($date)) . "</p>
                        <p><strong>⏰ Hora:</strong> " . substr($time, 0, 5) . "</p>
                        <p><strong>👥 Personas:</strong> $guests</p>
                        " . ($occasion ? "<p><strong>🎊 Ocasión:</strong> " . htmlspecialchars($occasion) . "</p>" : '') . "
                        " . ($comments ? "<p><strong>💬 Comentarios:</strong> " . htmlspecialchars($comments) . "</p>" : '') . "
                    </div>
                    <a href='" . SITE_URL . "/admin/reservas.php' class='btn'>Gestionar en el Admin</a>
                ";
                if ($adminEmail) sendEmail($adminEmail, "Nueva reserva de $name - #$id", emailTemplate('Nueva Reserva', $adminContent));

                $success = true;
            } catch (Exception $e) {
                error_log('Error al guardar reserva: ' . $e->getMessage());
                $error = 'Ocurrió un error al guardar la reserva. Por favor intenta de nuevo.';
            }
        } else {
            $error = implode('<br>', $errs);
        }
    }
}

include SITE_PATH . '/includes/header.php';
?>

<div class="reservas-page">
    <!-- Hero -->
    <div class="reservas-hero">
        <h1 class="reveal">Reservar una Mesa</h1>
        <p class="reveal reveal-delay-1">Reserva tu experiencia mexicana en La Chingada · Cartagena</p>
    </div>

    <div class="reservas-container">

        <!-- Info previa -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:2rem;">
            <?php
            $phone   = getSetting('phone','');
            $schedule= getSetting('schedule','');
            $infoItems = [
                ['icon'=>'📍','title'=>'Ubicación','val'=>getSetting('address','Cartagena, Colombia')],
                ['icon'=>'📞','title'=>'Teléfono','val'=>$phone],
                ['icon'=>'⏰','title'=>'Horarios','val'=>strtok($schedule,'|')],
            ];
            foreach ($infoItems as $info): ?>
            <div class="reveal" style="background:white;border-radius:12px;padding:1.25rem;box-shadow:var(--shadow-sm);text-align:center;">
                <div style="font-size:1.75rem;margin-bottom:0.5rem;"><?= $info['icon'] ?></div>
                <h4 style="font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-gray);margin-bottom:0.25rem;"><?= $info['title'] ?></h4>
                <p style="font-size:0.875rem;color:var(--color-dark);font-weight:500;"><?= e($info['val']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="reservas-card reveal">
            <?php if ($success): ?>
            <!-- Éxito -->
            <div style="text-align:center;padding:2rem 0;">
                <div style="font-size:4rem;margin-bottom:1rem;">🎉</div>
                <h2 style="font-family:var(--font-display);color:var(--color-primary);margin-bottom:0.75rem;">¡Reserva Recibida!</h2>
                <p style="color:var(--color-gray);margin-bottom:2rem;">Te enviaremos un email de confirmación a la brevedad. ¡Te esperamos!</p>
                <a href="<?= SITE_URL ?>/" class="btn btn--primary">Volver al inicio</a>
            </div>

            <?php else: ?>

            <?php if ($error): ?>
            <div class="alert alert--error" role="alert"><?= $error ?></div>
            <?php endif; ?>

            <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:0.25rem;">Completa tu reserva</h2>
            <p style="color:var(--color-gray);font-size:0.9rem;margin-bottom:2rem;">Todos los campos marcados con * son requeridos.</p>

            <form method="POST" action="" id="reservaForm" novalidate>
                <input type="hidden" name="reservar" value="1">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-grid">
                    <!-- Nombre -->
                    <div class="form-group">
                        <label for="name">Nombre completo *</label>
                        <input type="text" id="name" name="name"
                               value="<?= attr($_POST['name'] ?? '') ?>"
                               placeholder="Tu nombre" required autocomplete="name">
                        <span class="error-msg"></span>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email">Correo electrónico *</label>
                        <input type="email" id="email" name="email"
                               value="<?= attr($_POST['email'] ?? '') ?>"
                               placeholder="correo@ejemplo.com" required autocomplete="email">
                        <span class="error-msg"></span>
                    </div>

                    <!-- Teléfono -->
                    <div class="form-group">
                        <label for="phone">Teléfono / WhatsApp *</label>
                        <input type="tel" id="phone" name="phone"
                               value="<?= attr($_POST['phone'] ?? '') ?>"
                               placeholder="+57 300 123 4567" required autocomplete="tel">
                        <span class="error-msg"></span>
                    </div>

                    <!-- Personas -->
                    <div class="form-group">
                        <label for="personas">Número de personas *</label>
                        <select id="personas" name="personas" required>
                            <?php for ($i = 1; $i <= 20; $i++): ?>
                            <option value="<?= $i ?>" <?= (($_POST['personas'] ?? 2) == $i) ? 'selected' : '' ?>>
                                <?= $i ?> <?= $i === 1 ? 'persona' : 'personas' ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                        <span class="error-msg"></span>
                    </div>

                    <!-- Fecha -->
                    <div class="form-group">
                        <label for="fecha">Fecha de la reserva *</label>
                        <input type="date" id="fecha" name="fecha"
                               value="<?= attr($_POST['fecha'] ?? '') ?>"
                               min="<?= date('Y-m-d') ?>" required>
                        <span class="error-msg"></span>
                    </div>

                    <!-- Hora -->
                    <div class="form-group">
                        <label for="hora">Hora *</label>
                        <select id="hora" name="hora" required>
                            <option value="">Seleccionar hora…</option>
                            <?php foreach ($slots as $slot):
                                $t = substr($slot['time'], 0, 5);
                                $hour = (int)explode(':', $t)[0];
                                $ampm = $hour >= 12 ? 'PM' : 'AM';
                                $h12  = $hour > 12 ? $hour - 12 : ($hour === 0 ? 12 : $hour);
                            ?>
                            <option value="<?= e($t) ?>" <?= (($_POST['hora'] ?? '') === $t) ? 'selected' : '' ?>>
                                <?= $t ?> (<?= $h12 . ':' . substr($t, 3) . ' ' . $ampm ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="error-msg"></span>
                    </div>

                    <!-- Ocasión -->
                    <div class="form-group full-width">
                        <label for="ocasion">Ocasión especial (opcional)</label>
                        <select id="ocasion" name="ocasion">
                            <option value="">Sin ocasión especial</option>
                            <?php foreach ($ocasiones as $oc): ?>
                            <option value="<?= e($oc) ?>" <?= (($_POST['ocasion'] ?? '') === $oc) ? 'selected' : '' ?>>
                                <?= ucfirst(e($oc)) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Comentarios -->
                    <div class="form-group full-width">
                        <label for="comentarios">Comentarios o solicitudes especiales</label>
                        <textarea id="comentarios" name="comentarios"
                                  placeholder="Alergias, preferencias, decoración especial…"><?= e($_POST['comentarios'] ?? '') ?></textarea>
                    </div>
                </div>

                <p style="font-size:0.8rem;color:var(--color-gray);margin-bottom:1.5rem;">
                    Al enviar este formulario aceptas ser contactado para confirmar tu reserva. Recibirás un email de confirmación.
                </p>

                <div class="form-submit">
                    <button type="submit" class="btn btn--primary btn--lg">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>
                        Confirmar Reserva
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
// Bloquear días cerrados en el date picker
const closedDates = <?= $closedDatesJson ?>;
document.getElementById('fecha')?.addEventListener('input', function() {
    if (closedDates.includes(this.value)) {
        this.setCustomValidity('Este día el restaurante está cerrado.');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<button id="scrollTop" class="scroll-top">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>
</button>

<?php include SITE_PATH . '/includes/footer.php'; ?>
