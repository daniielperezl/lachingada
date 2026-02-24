/**
 * La Chingada - JavaScript Panel de Administración
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initImageUploads();
    initDeleteConfirm();
    initColorPickers();
    initDragSort();
    initTabs();
    initToasts();
});

// ============================================================
// SIDEBAR MÓVIL
// ============================================================
function initSidebar() {
    const toggle    = document.getElementById('menuToggle');
    const sidebar   = document.getElementById('adminSidebar');
    const overlay   = document.getElementById('sidebarOverlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        if (overlay) overlay.classList.toggle('visible');
    });

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('visible');
        });
    }
}

// ============================================================
// SUBIDA DE IMÁGENES CON PREVIEW
// ============================================================
function initImageUploads() {
    document.querySelectorAll('.upload-zone').forEach(zone => {
        const input   = zone.querySelector('input[type="file"]');
        const preview = zone.closest('.form-group, .upload-wrapper')?.querySelector('.image-preview');

        if (!input) return;

        // Click para seleccionar
        zone.addEventListener('click', (e) => {
            if (!e.target.closest('.image-preview__remove')) {
                input.click();
            }
        });

        // Drag & Drop
        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.classList.add('dragover');
        });

        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));

        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length) handleFileSelect(files[0], zone, preview, input);
        });

        // Selección normal
        input.addEventListener('change', () => {
            if (input.files[0]) handleFileSelect(input.files[0], zone, preview, input);
        });
    });
}

function handleFileSelect(file, zone, previewContainer, input) {
    if (!file.type.startsWith('image/')) {
        showAdminToast('Solo se permiten imágenes.', 'error');
        return;
    }

    if (file.size > 6 * 1024 * 1024) {
        showAdminToast('La imagen no puede superar 6MB.', 'error');
        return;
    }

    const reader = new FileReader();
    reader.onload = (e) => {
        // Mostrar preview
        const img = previewContainer?.querySelector('img');
        if (img) {
            img.src = e.target.result;
            img.parentElement.style.display = 'block';
        } else if (previewContainer) {
            previewContainer.innerHTML = `
                <div class="image-preview" style="display:inline-block">
                    <img src="${e.target.result}" alt="Preview">
                    <button type="button" class="image-preview__remove" onclick="clearImagePreview(this)">×</button>
                </div>`;
        }

        // Actualizar zona
        const zoneText = zone.querySelector('.upload-zone__text');
        if (zoneText) {
            zoneText.innerHTML = `<strong>✓</strong> ${file.name}`;
        }
    };
    reader.readAsDataURL(file);
}

function clearImagePreview(btn) {
    const preview   = btn.closest('.image-preview');
    const wrapper   = preview?.closest('.upload-wrapper, .form-group');
    const input     = wrapper?.querySelector('input[type="file"]');
    const clearInput = wrapper?.querySelector('input[name$="_clear"]');

    if (input) input.value = '';
    if (clearInput) clearInput.value = '1';
    if (preview) preview.remove();
}

window.clearImagePreview = clearImagePreview;

// ============================================================
// CONFIRMACIÓN DE ELIMINACIÓN
// ============================================================
function initDeleteConfirm() {
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.dataset.confirm || '¿Estás seguro de eliminar este elemento?';
            if (!confirm(message)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
}

// ============================================================
// COLOR PICKERS
// ============================================================
function initColorPickers() {
    document.querySelectorAll('.color-input-group').forEach(group => {
        const colorInput = group.querySelector('input[type="color"]');
        const textInput  = group.querySelector('input[type="text"]');

        if (!colorInput || !textInput) return;

        colorInput.addEventListener('input', () => {
            textInput.value = colorInput.value;
            updateSiteColors();
        });

        textInput.addEventListener('input', () => {
            const hex = textInput.value;
            if (/^#[0-9a-fA-F]{6}$/.test(hex)) {
                colorInput.value = hex;
                updateSiteColors();
            }
        });
    });
}

function updateSiteColors() {
    const primary   = document.querySelector('input[name="color_primary"]');
    const secondary = document.querySelector('input[name="color_secondary"]');

    if (primary?.value) {
        document.documentElement.style.setProperty('--admin-accent', primary.value);
    }
}

// ============================================================
// DRAG AND DROP (REORDENAR)
// ============================================================
function initDragSort() {
    document.querySelectorAll('[data-sortable]').forEach(list => {
        let dragging = null;

        list.querySelectorAll('[data-sort-item]').forEach(item => {
            item.setAttribute('draggable', 'true');

            item.addEventListener('dragstart', () => {
                dragging = item;
                item.classList.add('dragging');
                setTimeout(() => item.style.opacity = '0.5', 0);
            });

            item.addEventListener('dragend', () => {
                dragging = null;
                item.classList.remove('dragging');
                item.style.opacity = '';
                updateSortOrder(list);
            });

            item.addEventListener('dragover', (e) => {
                e.preventDefault();
                const after = getDragAfterElement(list, e.clientY);
                if (after) {
                    list.insertBefore(dragging, after);
                } else {
                    list.appendChild(dragging);
                }
            });
        });
    });
}

function getDragAfterElement(container, y) {
    const draggableElements = [...container.querySelectorAll('[data-sort-item]:not(.dragging)')];
    return draggableElements.reduce((closest, child) => {
        const box    = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) {
            return { offset, element: child };
        }
        return closest;
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}

function updateSortOrder(list) {
    const items = list.querySelectorAll('[data-sort-item]');
    const orders = [];

    items.forEach((item, index) => {
        const id      = item.dataset.id;
        const orderEl = item.querySelector('[data-order-input]');
        if (orderEl) orderEl.value = index;
        orders.push({ id, order: index });
    });

    // Enviar nueva orden al servidor vía AJAX
    const endpoint = list.dataset.sortable;
    if (endpoint) {
        fetch(endpoint, {
            method:  'POST',
            headers: {
                'Content-Type':     'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token':     document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ orders })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) showAdminToast('Orden actualizado.');
        })
        .catch(() => showAdminToast('Error al guardar orden.', 'error'));
    }
}

// ============================================================
// TABS
// ============================================================
function initTabs() {
    document.querySelectorAll('.admin-tabs').forEach(tabGroup => {
        const tabs    = tabGroup.querySelectorAll('.admin-tab');
        const panels  = document.querySelectorAll('[data-tab-panel]');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.tab;

                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                panels.forEach(panel => {
                    panel.style.display = panel.dataset.tabPanel === target ? '' : 'none';
                });
            });
        });
    });
}

// ============================================================
// TOASTS (NOTIFICACIONES)
// ============================================================
function initToasts() {
    // Mostrar mensajes flash del servidor
    document.querySelectorAll('[data-flash]').forEach(el => {
        showAdminToast(el.dataset.flash, el.dataset.flashType || 'success');
        el.remove();
    });
}

function showAdminToast(message, type = 'success') {
    const colors = {
        success: '#059669',
        error:   '#dc2626',
        warning: '#d97706',
        info:    '#2563eb',
    };

    const toast = document.createElement('div');
    toast.textContent = message;

    Object.assign(toast.style, {
        position:     'fixed',
        top:          '1.5rem',
        right:        '1.5rem',
        background:   colors[type] || colors.success,
        color:        'white',
        padding:      '0.75rem 1.5rem',
        borderRadius: '10px',
        fontWeight:   '600',
        fontSize:     '0.875rem',
        zIndex:       '99999',
        boxShadow:    '0 4px 20px rgba(0,0,0,0.2)',
        transform:    'translateX(120%)',
        transition:   'transform 0.3s ease',
        maxWidth:     '350px',
    });

    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.transform = 'translateX(0)';
    });

    setTimeout(() => {
        toast.style.transform = 'translateX(120%)';
        setTimeout(() => toast.remove(), 350);
    }, 4000);
}

window.showAdminToast = showAdminToast;

// ============================================================
// AJAX: CAMBIO DE ESTADO RESERVAS
// ============================================================
function changeReservationStatus(id, status, csrfToken) {
    if (!confirm(`¿Cambiar estado a "${status}"?`)) return;

    fetch('/admin/reservas.php', {
        method:  'POST',
        headers: {
            'Content-Type':     'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: `action=change_status&id=${id}&status=${status}&csrf_token=${csrfToken}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAdminToast(data.message || 'Estado actualizado.');
            const badge = document.querySelector(`[data-reservation-id="${id}"] .status-badge`);
            if (badge) {
                badge.className = `status-badge status-badge--${status}`;
                badge.innerHTML = `<span></span> ${getStatusLabel(status)}`;
            }
        } else {
            showAdminToast(data.message || 'Error al actualizar.', 'error');
        }
    })
    .catch(() => showAdminToast('Error de conexión.', 'error'));
}

function getStatusLabel(status) {
    const labels = {
        pending:   'Pendiente',
        confirmed: 'Confirmada',
        cancelled: 'Cancelada',
        completed: 'Completada',
    };
    return labels[status] || status;
}

window.changeReservationStatus = changeReservationStatus;

// ============================================================
// AJAX: PROBAR CONEXIÓN BD (INSTALADOR)
// ============================================================
window.testDbConnection = async function(event) {
    event.preventDefault();
    const btn = event.target;
    const form = document.getElementById('dbForm');
    if (!form) return;

    const formData = new FormData(form);
    const resultEl = document.getElementById('dbTestResult');

    btn.disabled = true;
    btn.textContent = 'Probando...';

    try {
        const res  = await fetch('/install.php?action=test_db', {
            method:  'POST',
            body:    formData,
        });
        const data = await res.json();

        if (resultEl) {
            resultEl.className = `admin-alert admin-alert--${data.success ? 'success' : 'error'}`;
            resultEl.textContent = data.message;
            resultEl.style.display = 'flex';
        }
    } catch (e) {
        if (resultEl) {
            resultEl.className = 'admin-alert admin-alert--error';
            resultEl.textContent = 'Error de conexión con el servidor.';
            resultEl.style.display = 'flex';
        }
    } finally {
        btn.disabled = false;
        btn.textContent = 'Probar Conexión';
    }
};

// ============================================================
// TOGGLE MODO MANTENIMIENTO RÁPIDO
// ============================================================
const maintenanceToggle = document.getElementById('maintenanceToggle');
if (maintenanceToggle) {
    maintenanceToggle.addEventListener('change', async function() {
        const value     = this.checked ? '1' : '0';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const res = await fetch('/admin/configuracion.php', {
            method:  'POST',
            headers: {
                'Content-Type':     'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: `action=toggle_maintenance&value=${value}&csrf_token=${csrfToken}`
        });

        const data = await res.json();
        if (data.success) {
            showAdminToast(value === '1' ? 'Modo mantenimiento activado.' : 'Sitio en línea.');
        } else {
            showAdminToast('Error al cambiar modo.', 'error');
            this.checked = !this.checked; // Revertir
        }
    });
}

// ============================================================
// EXPORTAR RESERVAS A CSV
// ============================================================
window.exportReservations = function(filters) {
    const params = new URLSearchParams(filters || {});
    params.set('action', 'export_csv');
    window.location.href = `/admin/reservas.php?${params.toString()}`;
};
