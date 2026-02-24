<?php
/**
 * La Chingada - Dashboard del Admin
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

// Estadísticas
$statsToday = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "reservations WHERE DATE(created_at) = CURDATE()");
$statsWeek  = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "reservations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$statsMonth = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "reservations WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$statsPending = dbQueryOne("SELECT COUNT(*) as c FROM " . DB_PREFIX . "reservations WHERE status = 'pending'");

// Últimas reservas
$lastReservations = dbQuery(
    "SELECT * FROM " . DB_PREFIX . "reservations ORDER BY created_at DESC LIMIT 8"
);

// Platos activos e inactivos
$menuStats = dbQueryOne("SELECT SUM(active=1) as active, SUM(active=0) as inactive FROM " . DB_PREFIX . "menu_items");

renderAdminLayout('Dashboard', function() use ($statsToday, $statsWeek, $statsMonth, $statsPending, $lastReservations, $menuStats) {
    $maintenance = getSetting('maintenance_mode', '0') === '1';
?>

<!-- Estadísticas rápidas -->
<div class="stats-grid">
    <div class="stat-card" style="--stat-color:#C0392B;--stat-bg:rgba(192,57,43,0.1)">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>
        </div>
        <div class="stat-card__value"><?= (int)($statsToday['c'] ?? 0) ?></div>
        <div class="stat-card__label">Reservas hoy</div>
    </div>
    <div class="stat-card" style="--stat-color:#E67E22;--stat-bg:rgba(230,126,34,0.1)">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M9 11H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2zm2-7h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V9h14v11z"/></svg>
        </div>
        <div class="stat-card__value"><?= (int)($statsWeek['c'] ?? 0) ?></div>
        <div class="stat-card__label">Esta semana</div>
    </div>
    <div class="stat-card" style="--stat-color:#1B4332;--stat-bg:rgba(27,67,50,0.1)">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/></svg>
        </div>
        <div class="stat-card__value"><?= (int)($statsMonth['c'] ?? 0) ?></div>
        <div class="stat-card__label">Este mes</div>
    </div>
    <div class="stat-card" style="--stat-color:#d97706;--stat-bg:#fffbeb">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        </div>
        <div class="stat-card__value"><?= (int)($statsPending['c'] ?? 0) ?></div>
        <div class="stat-card__label">Pendientes</div>
    </div>
    <div class="stat-card" style="--stat-color:#2563eb;--stat-bg:#eff6ff">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
        </div>
        <div class="stat-card__value"><?= (int)($menuStats['active'] ?? 0) ?></div>
        <div class="stat-card__label">Platos activos</div>
    </div>
</div>

<!-- Alerta modo mantenimiento -->
<?php if ($maintenance): ?>
<div class="admin-alert admin-alert--warning" style="margin-bottom:1.5rem;">
    ⚠ El sitio está en <strong>Modo Mantenimiento</strong>. Los visitantes verán la página de mantenimiento.
    <a href="<?= ADMIN_URL ?>/configuracion.php" style="margin-left:0.5rem;text-decoration:underline;">Desactivar</a>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 280px;gap:1.5rem;align-items:start;">

    <!-- Últimas reservas -->
    <div class="admin-table-card">
        <div class="admin-table-card__header">
            <span class="admin-table-card__title">Últimas Reservas</span>
            <a href="<?= ADMIN_URL ?>/reservas.php" class="btn-admin btn-admin--secondary btn-admin--sm">Ver todas</a>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Personas</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lastReservations)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:#9ca3af;">No hay reservas aún.</td></tr>
                    <?php else: ?>
                    <?php foreach ($lastReservations as $r): ?>
                    <tr data-reservation-id="<?= $r['id'] ?>">
                        <td style="font-weight:600;color:#9ca3af;">#<?= $r['id'] ?></td>
                        <td>
                            <div style="font-weight:600;"><?= e($r['name']) ?></div>
                            <div style="font-size:0.75rem;color:#9ca3af;"><?= e($r['email']) ?></div>
                        </td>
                        <td>
                            <?= date('d/m/Y', strtotime($r['date'])) ?><br>
                            <small style="color:#9ca3af;"><?= substr($r['time'], 0, 5) ?></small>
                        </td>
                        <td><?= $r['guests'] ?> pers.</td>
                        <td>
                            <span class="status-badge status-badge--<?= e($r['status']) ?>">
                                <?= ['pending'=>'Pendiente','confirmed'=>'Confirmada','cancelled'=>'Cancelada','completed'=>'Completada'][$r['status']] ?? $r['status'] ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?= ADMIN_URL ?>/reservas.php?id=<?= $r['id'] ?>" class="action-btn action-btn--view" title="Ver">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Acciones rápidas -->
    <div style="display:flex;flex-direction:column;gap:1rem;">
        <div class="admin-card">
            <div class="admin-card__header">
                <span class="admin-card__title">Acciones Rápidas</span>
            </div>
            <div class="admin-card__body" style="padding:1rem;">
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <a href="<?= ADMIN_URL ?>/reservas.php" class="btn-admin btn-admin--primary" style="justify-content:flex-start;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>
                        Gestionar Reservas
                    </a>
                    <a href="<?= ADMIN_URL ?>/menu.php?action=new" class="btn-admin btn-admin--secondary" style="justify-content:flex-start;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        Agregar Plato
                    </a>
                    <a href="<?= ADMIN_URL ?>/galeria.php" class="btn-admin btn-admin--secondary" style="justify-content:flex-start;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                        Subir Fotos
                    </a>
                    <a href="<?= ADMIN_URL ?>/configuracion.php" class="btn-admin btn-admin--secondary" style="justify-content:flex-start;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.07,0.94l-2.03,1.58c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/></svg>
                        Configuración
                    </a>
                </div>
            </div>
        </div>

        <!-- Estado del sitio -->
        <div class="admin-card">
            <div class="admin-card__header">
                <span class="admin-card__title">Estado del Sitio</span>
            </div>
            <div class="admin-card__body" style="padding:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
                    <div>
                        <div style="font-size:0.875rem;font-weight:600;">Modo Mantenimiento</div>
                        <div style="font-size:0.75rem;color:#9ca3af;"><?= $maintenance ? 'Sitio en mantenimiento' : 'Sitio en línea' ?></div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" id="maintenanceToggle" <?= $maintenance ? 'checked' : '' ?>>
                        <div class="toggle-switch__track"></div>
                    </label>
                </div>
                <a href="<?= SITE_URL ?>/" target="_blank" style="font-size:0.8rem;color:#C0392B;">
                    → Ver sitio público
                </a>
            </div>
        </div>
    </div>
</div>

<?php
}, 'dashboard');
?>
