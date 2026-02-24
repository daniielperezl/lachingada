<?php
/**
 * La Chingada - Gestión de Reservas
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$csrf    = adminCsrfToken();
$msg     = '';
$msgType = 'success';

// ── AJAX: Cambiar estado ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAjax()) {
    if (!adminVerifyCsrf()) { jsonResponse(false, 'CSRF inválido.'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'change_status') {
        $id     = (int)($_POST['id']     ?? 0);
        $status = $_POST['status'] ?? '';
        $validStatuses = ['pending','confirmed','cancelled','completed'];

        if (!$id || !in_array($status, $validStatuses)) {
            jsonResponse(false, 'Datos inválidos.');
        }

        dbExecute("UPDATE " . DB_PREFIX . "reservations SET status = ? WHERE id = ?", [$status, $id]);

        // Enviar email si confirmada o cancelada
        $res = dbQueryOne("SELECT * FROM " . DB_PREFIX . "reservations WHERE id = ?", [$id]);
        if ($res && in_array($status, ['confirmed','cancelled'])) {
            $msg2 = $status === 'confirmed'
                ? "<h2>¡Reserva Confirmada! ✓</h2><p>Hola <strong>" . htmlspecialchars($res['name']) . "</strong>, tu reserva del " . date('d/m/Y', strtotime($res['date'])) . " a las " . substr($res['time'],0,5) . " ha sido <strong>confirmada</strong>. ¡Te esperamos!</p>"
                : "<h2>Reserva Cancelada</h2><p>Hola <strong>" . htmlspecialchars($res['name']) . "</strong>, lamentamos informarte que tu reserva del " . date('d/m/Y', strtotime($res['date'])) . " ha sido cancelada. Si tienes dudas contáctanos.</p>";
            sendEmail($res['email'], ($status === 'confirmed' ? 'Reserva Confirmada' : 'Reserva Cancelada') . ' - ' . getSetting('site_name','La Chingada'), emailTemplate('Actualización de Reserva', $msg2), $res['name']);
        }

        jsonResponse(true, 'Estado actualizado.');
    }

    jsonResponse(false, 'Acción desconocida.');
}

// ── Exportar CSV ──
if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
    $filterDate   = sanitizeText($_GET['date']   ?? '');
    $filterStatus = sanitizeText($_GET['status'] ?? '');

    $sql    = "SELECT * FROM " . DB_PREFIX . "reservations WHERE 1=1";
    $params = [];
    if ($filterDate)   { $sql .= " AND date = ?";   $params[] = $filterDate; }
    if ($filterStatus) { $sql .= " AND status = ?"; $params[] = $filterStatus; }
    $sql .= " ORDER BY date DESC, time ASC";

    $rows = dbQuery($sql, $params);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reservas-' . date('Ymd') . '.csv"');
    $fp = fopen('php://output', 'w');
    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($fp, ['ID','Nombre','Email','Teléfono','Fecha','Hora','Personas','Ocasión','Comentarios','Estado','Creada']);
    foreach ($rows as $r) {
        fputcsv($fp, [$r['id'],$r['name'],$r['email'],$r['phone'],$r['date'],$r['time'],$r['guests'],$r['occasion'],$r['comments'],$r['status'],$r['created_at']]);
    }
    fclose($fp);
    exit;
}

// ── Filtros ──
$filterDate   = sanitizeText($_GET['date']   ?? '');
$filterStatus = sanitizeText($_GET['status'] ?? '');
$page         = max(1, (int)($_GET['p'] ?? 1));
$perPage      = 20;

$sql    = "SELECT * FROM " . DB_PREFIX . "reservations WHERE 1=1";
$params = [];
if ($filterDate)   { $sql .= " AND date = ?";   $params[] = $filterDate; }
if ($filterStatus) { $sql .= " AND status = ?"; $params[] = $filterStatus; }

// Total
$countSql = str_replace('SELECT *', 'SELECT COUNT(*) as c', $sql);
$total    = (int)(dbQueryOne($countSql, $params)['c'] ?? 0);
$pages    = ceil($total / $perPage);

$sql   .= " ORDER BY date DESC, time ASC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = ($page - 1) * $perPage;
$reservations = dbQuery($sql, $params);

$statusLabels = ['pending'=>'Pendiente','confirmed'=>'Confirmada','cancelled'=>'Cancelada','completed'=>'Completada'];

renderAdminLayout('Gestión de Reservas', function() use ($reservations, $filterDate, $filterStatus, $statusLabels, $csrf, $page, $pages, $total) {
?>

<div class="admin-table-card">
    <div class="admin-table-card__header" style="flex-wrap:wrap;gap:1rem;">
        <span class="admin-table-card__title">Reservas (<?= $total ?>)</span>
        <div class="admin-filters">
            <form method="GET" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <input type="date" name="date" value="<?= attr($filterDate) ?>" title="Filtrar por fecha">
                <select name="status">
                    <option value="">Todos los estados</option>
                    <?php foreach (['pending','confirmed','cancelled','completed'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $statusLabels[$s] ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-admin btn-admin--primary btn-admin--sm">Filtrar</button>
                <?php if ($filterDate || $filterStatus): ?>
                <a href="?" class="btn-admin btn-admin--secondary btn-admin--sm">Limpiar</a>
                <?php endif; ?>
            </form>
            <button onclick="exportReservations({date:'<?= attr($filterDate) ?>',status:'<?= attr($filterStatus) ?>'})"
                    class="btn-admin btn-admin--secondary btn-admin--sm">
                ↓ Exportar CSV
            </button>
        </div>
    </div>

    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Fecha / Hora</th>
                    <th>Personas</th>
                    <th>Ocasión</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                <tr><td colspan="7" style="text-align:center;padding:2rem;color:#9ca3af;">No hay reservas con esos filtros.</td></tr>
                <?php else: ?>
                <?php foreach ($reservations as $r): ?>
                <tr data-reservation-id="<?= $r['id'] ?>">
                    <td style="color:#9ca3af;font-weight:600;">#<?= $r['id'] ?></td>
                    <td>
                        <div style="font-weight:600;"><?= e($r['name']) ?></div>
                        <div style="font-size:0.75rem;color:#6b7280;"><?= e($r['email']) ?></div>
                        <div style="font-size:0.75rem;color:#6b7280;"><?= e($r['phone']) ?></div>
                    </td>
                    <td>
                        <div style="font-weight:600;"><?= date('d/m/Y', strtotime($r['date'])) ?></div>
                        <div style="font-size:0.8rem;color:#6b7280;"><?= substr($r['time'], 0, 5) ?></div>
                        <div style="font-size:0.72rem;color:#9ca3af;"><?= date('d/m H:i', strtotime($r['created_at'])) ?></div>
                    </td>
                    <td><?= (int)$r['guests'] ?></td>
                    <td><?= e($r['occasion'] ?: '—') ?></td>
                    <td>
                        <select class="status-select" style="font-size:0.8rem;padding:0.3rem 0.5rem;border:1px solid #e5e7eb;border-radius:6px;"
                                onchange="changeReservationStatus(<?= $r['id'] ?>, this.value, '<?= e($csrf) ?>')">
                            <?php foreach ($statusLabels as $sv => $sl): ?>
                            <option value="<?= $sv ?>" <?= $r['status'] === $sv ? 'selected' : '' ?>><?= $sl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <div style="display:flex;gap:0.4rem;">
                            <?php if ($r['comments']): ?>
                            <button class="action-btn action-btn--view" title="<?= attr($r['comments']) ?>">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                            </button>
                            <?php endif; ?>
                            <a href="mailto:<?= attr($r['email']) ?>" class="action-btn action-btn--email" title="Enviar email">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?><a href="?p=<?= $page-1 ?>&date=<?= urlencode($filterDate) ?>&status=<?= urlencode($filterStatus) ?>">‹</a><?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($pages,$page+2); $i++): ?>
        <?php if ($i === $page): ?><span class="current"><?= $i ?></span><?php else: ?>
        <a href="?p=<?= $i ?>&date=<?= urlencode($filterDate) ?>&status=<?= urlencode($filterStatus) ?>"><?= $i ?></a>
        <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><a href="?p=<?= $page+1 ?>&date=<?= urlencode($filterDate) ?>&status=<?= urlencode($filterStatus) ?>">›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php }, 'reservas'); ?>
