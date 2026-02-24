/**
 * La Chingada - JavaScript Principal
 * Sin dependencias externas (Alpine.js se carga por CDN)
 */

'use strict';

// ============================================================
// INICIALIZACIÓN
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    initScrollAnimations();
    initScrollTop();
    initMenuPage();
    initReservasPage();
    initGalleryLightbox();
    initSmoothScroll();
});

// ============================================================
// ANIMACIONES DE SCROLL (Intersection Observer)
// ============================================================
function initScrollAnimations() {
    const elements = document.querySelectorAll('.reveal, [data-reveal]');

    if (!elements.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -50px 0px'
    });

    elements.forEach(el => observer.observe(el));
}

// ============================================================
// BOTÓN SCROLL TOP
// ============================================================
function initScrollTop() {
    const btn = document.getElementById('scrollTop');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        btn.classList.toggle('visible', window.scrollY > 500);
    }, { passive: true });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ============================================================
// SCROLL SUAVE PARA LINKS INTERNOS
// ============================================================
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', (e) => {
            const target = document.querySelector(link.getAttribute('href'));
            if (!target) return;
            e.preventDefault();
            const offset = 90; // altura navbar
            const top = target.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
        });
    });
}

// ============================================================
// PÁGINA MENÚ - FILTROS Y BÚSQUEDA
// ============================================================
function initMenuPage() {
    const menuPage = document.getElementById('menuPage');
    if (!menuPage) return;

    const searchInput = document.getElementById('menuSearch');
    const catBtns     = document.querySelectorAll('.menu-cat-btn');
    const allItems    = document.querySelectorAll('.menu-item-card');
    const sections    = document.querySelectorAll('.menu-section');

    let activeCategory = 'all';
    let searchQuery    = '';

    // Filtrar por categoría
    catBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            catBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.dataset.cat || 'all';
            filterItems();

            // Scroll suave a la sección si es categoría específica
            if (activeCategory !== 'all') {
                const section = document.querySelector(`[data-section="${activeCategory}"]`);
                if (section) {
                    setTimeout(() => {
                        const top = section.getBoundingClientRect().top + window.scrollY - 140;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }, 150);
                }
            }
        });
    });

    // Búsqueda en tiempo real
    if (searchInput) {
        let searchTimer;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchQuery = searchInput.value.toLowerCase().trim();
                filterItems();
            }, 200);
        });
    }

    function filterItems() {
        let visibleCount = 0;

        allItems.forEach(item => {
            const cat    = item.dataset.category || '';
            const name   = (item.dataset.name || '').toLowerCase();
            const desc   = (item.dataset.desc || '').toLowerCase();
            const badges = (item.dataset.badges || '').toLowerCase();

            const matchCat    = activeCategory === 'all' || cat === activeCategory;
            const matchSearch = !searchQuery ||
                                name.includes(searchQuery) ||
                                desc.includes(searchQuery) ||
                                badges.includes(searchQuery);

            const show = matchCat && matchSearch;
            item.style.display = show ? '' : 'none';
            if (show) visibleCount++;

            // Animación de entrada
            if (show) {
                item.style.opacity = '0';
                item.style.transform = 'translateY(15px)';
                requestAnimationFrame(() => {
                    item.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                });
            }
        });

        // Mostrar/ocultar secciones vacías
        sections.forEach(section => {
            const sectionCat   = section.dataset.section;
            const sectionItems = section.querySelectorAll('.menu-item-card:not([style*="display: none"])');
            const hasVisible   = Array.from(sectionItems).some(el => el.style.display !== 'none');

            if (activeCategory === 'all' || activeCategory === sectionCat) {
                section.style.display = hasVisible ? '' : 'none';
            } else {
                section.style.display = (activeCategory === sectionCat) ? '' : 'none';
            }
        });

        // Mostrar mensaje "sin resultados"
        const noResults = document.getElementById('noResults');
        if (noResults) {
            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }
}

// ============================================================
// MODAL DETALLE PLATO
// ============================================================
function openDishModal(data) {
    const modal = document.getElementById('dishModal');
    if (!modal) return;

    // Llenar datos en el modal
    const img    = modal.querySelector('.modal-image');
    const title  = modal.querySelector('.modal-title');
    const price  = modal.querySelector('.modal-price');
    const desc   = modal.querySelector('.modal-desc');
    const badges = modal.querySelector('.modal-badges');

    if (img)    img.src = data.image || '/assets/images/placeholder.svg';
    if (title)  title.textContent = data.name || '';
    if (price)  price.textContent = data.price || '';
    if (desc)   desc.textContent  = data.description || '';

    if (badges && data.badges) {
        badges.innerHTML = data.badges.map(b => {
            const classes = {
                popular:     'badge--popular',
                new:         'badge--new',
                'sin-gluten':'badge--gluten',
                vegetariano: 'badge--veggie',
                picante:     'badge--spicy',
            };
            const label = {
                popular:     'Popular',
                new:         'Nuevo',
                'sin-gluten':'Sin Gluten',
                vegetariano: 'Vegetariano',
                picante:     'Picante 🌶',
            };
            return `<span class="badge ${classes[b] || ''}">${label[b] || b}</span>`;
        }).join('');
    } else if (badges) {
        badges.innerHTML = '';
    }

    modal.removeAttribute('hidden');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    // Cerrar con Escape
    document.addEventListener('keydown', closeModalOnEscape);
}

function closeDishModal() {
    const modal = document.getElementById('dishModal');
    if (!modal) return;
    modal.setAttribute('hidden', '');
    modal.style.display = 'none';
    document.body.style.overflow = '';
    document.removeEventListener('keydown', closeModalOnEscape);
}

function closeModalOnEscape(e) {
    if (e.key === 'Escape') closeDishModal();
}

// ============================================================
// GALERÍA - LIGHTBOX
// ============================================================
function initGalleryLightbox() {
    const gallery = document.getElementById('galeriaGrid');
    if (!gallery) return;

    const lightbox    = document.getElementById('lightbox');
    const lightboxImg = lightbox?.querySelector('.lightbox__img');

    if (!lightbox || !lightboxImg) return;

    gallery.addEventListener('click', (e) => {
        const item = e.target.closest('.galeria-item');
        if (!item) return;

        const img = item.querySelector('img');
        if (!img) return;

        lightboxImg.src = img.dataset.full || img.src;
        lightboxImg.alt = img.alt;
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    });

    // Cerrar lightbox
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox || e.target.closest('.lightbox__close')) {
            lightbox.style.display = 'none';
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && lightbox.style.display === 'flex') {
            lightbox.style.display = 'none';
            document.body.style.overflow = '';
        }
    });
}

// ============================================================
// PÁGINA RESERVAS - VALIDACIÓN EN TIEMPO REAL
// ============================================================
function initReservasPage() {
    const form = document.getElementById('reservaForm');
    if (!form) return;

    // Validación de fecha mínima (hoy)
    const dateInput = form.querySelector('input[name="fecha"]');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
    }

    // Validación en tiempo real por campo
    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('blur', () => validateField(field));
        field.addEventListener('input', () => {
            if (field.parentElement.classList.contains('has-error')) {
                validateField(field);
            }
        });
    });

    // Submit con validación completa
    form.addEventListener('submit', (e) => {
        let valid = true;
        form.querySelectorAll('[required]').forEach(field => {
            if (!validateField(field)) valid = false;
        });
        if (!valid) {
            e.preventDefault();
            const firstError = form.querySelector('.has-error');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
}

function validateField(field) {
    const group = field.closest('.form-group');
    if (!group) return true;

    const errorMsg = group.querySelector('.error-msg');
    let valid = true;
    let message = '';

    if (field.required && !field.value.trim()) {
        valid = false;
        message = 'Este campo es requerido.';
    } else if (field.type === 'email' && field.value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(field.value)) {
            valid = false;
            message = 'Ingresa un email válido.';
        }
    } else if (field.type === 'tel' && field.value) {
        const phoneRegex = /^[\d\s\+\-\(\)]{7,20}$/;
        if (!phoneRegex.test(field.value)) {
            valid = false;
            message = 'Ingresa un teléfono válido.';
        }
    } else if (field.name === 'personas' && field.value) {
        const num = parseInt(field.value);
        if (isNaN(num) || num < 1 || num > 20) {
            valid = false;
            message = 'Número de personas entre 1 y 20.';
        }
    }

    group.classList.toggle('has-error', !valid);
    field.classList.toggle('error', !valid);

    if (errorMsg) errorMsg.textContent = message;

    return valid;
}

// ============================================================
// FORMULARIO CONTACTO - AJAX SUBMIT
// ============================================================
const contactForm = document.getElementById('contactForm');
if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const btn     = contactForm.querySelector('[type="submit"]');
        const alertEl = document.getElementById('contactAlert');
        const formData = new FormData(contactForm);

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner" style="width:18px;height:18px;display:inline-block"></span> Enviando...';

        try {
            const res = await fetch(contactForm.action || window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const data = await res.json();

            if (alertEl) {
                alertEl.className = `alert ${data.success ? 'alert--success' : 'alert--error'}`;
                alertEl.textContent = data.message;
                alertEl.style.display = 'block';
                alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            if (data.success) contactForm.reset();
        } catch (err) {
            if (alertEl) {
                alertEl.className = 'alert alert--error';
                alertEl.textContent = 'Error al enviar. Por favor intenta nuevamente.';
                alertEl.style.display = 'block';
            }
        } finally {
            btn.disabled = false;
            btn.textContent = 'Enviar Mensaje';
        }
    });
}

// ============================================================
// CONTADOR ANIMADO (HISTORIA)
// ============================================================
function animateCounter(element, target, duration = 1500) {
    const start   = 0;
    const step    = target / (duration / 16);
    let current   = start;

    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 16);
}

// Iniciar contadores cuando entran al viewport
const counters = document.querySelectorAll('[data-counter]');
if (counters.length) {
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el     = entry.target;
                const target = parseInt(el.dataset.counter);
                animateCounter(el, target);
                counterObserver.unobserve(el);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => counterObserver.observe(c));
}

// ============================================================
// UTILIDAD: TOAST NOTIFICATIONS
// ============================================================
function showToast(message, type = 'success', duration = 3500) {
    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;
    toast.textContent = message;

    Object.assign(toast.style, {
        position:   'fixed',
        bottom:     '1.5rem',
        left:       '50%',
        transform:  'translateX(-50%) translateY(80px)',
        background: type === 'success' ? '#059669' : '#dc2626',
        color:      'white',
        padding:    '0.75rem 1.5rem',
        borderRadius: '50px',
        fontWeight: '600',
        fontSize:   '0.875rem',
        zIndex:     '99999',
        boxShadow:  '0 4px 20px rgba(0,0,0,0.2)',
        transition: 'transform 0.3s ease',
        pointerEvents: 'none',
    });

    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.transform = 'translateX(-50%) translateY(0)';
    });

    setTimeout(() => {
        toast.style.transform = 'translateX(-50%) translateY(80px)';
        setTimeout(() => toast.remove(), 400);
    }, duration);
}

// Exponer funciones globalmente para uso en HTML
window.openDishModal  = openDishModal;
window.closeDishModal = closeDishModal;
window.showToast      = showToast;
