import './bootstrap';

/*
 * Formularios modales de SATDE (crear y editar en la misma vista).
 *
 * Un botón abre el modal así:
 *   <button data-modal="modal-carrera"
 *           data-titulo="Editar carrera"
 *           data-accion="/admin/carreras/3"
 *           data-metodo="PUT"
 *           data-registro='{"clave":"ISC","nombre":"...","activa":true}'>
 *
 * Si la validación falla, Laravel regresa a la página y el modal se vuelve
 * a abrir solo, con los valores escritos y los errores (data-reabrir="1").
 */

function abrirModal(boton) {
    const dialog = document.getElementById(boton.dataset.modal);
    if (!dialog) return;
    const form = dialog.querySelector('form');

    form.reset();
    form.action = boton.dataset.accion;
    form.elements.namedItem('_method').value = boton.dataset.metodo || 'POST';
    form.elements.namedItem('_accion').value = boton.dataset.accion;
    form.elements.namedItem('_titulo').value = boton.dataset.titulo || '';
    dialog.querySelector('[data-titulo]').textContent = boton.dataset.titulo || '';

    // Limpia errores de un intento anterior
    dialog.querySelectorAll('[data-error], [data-errores]').forEach((el) => el.remove());

    // Llena los campos con el registro (vacío al crear)
    const registro = JSON.parse(boton.dataset.registro || '{}');
    for (const [nombre, valor] of Object.entries(registro)) {
        const campo = form.elements.namedItem(nombre);
        if (!campo) continue;
        if (campo.type === 'checkbox') {
            campo.checked = Boolean(valor);
        } else {
            campo.value = valor ?? '';
        }
    }

    dialog.showModal();
    form.querySelector('input:not([type=hidden]), select, textarea')?.focus();
}

document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-modal]');
    if (boton) {
        evento.preventDefault();
        abrirModal(boton);
        return;
    }
    if (evento.target.closest('[data-cerrar]')) {
        evento.target.closest('dialog')?.close();
    }
});

// Confirmación antes de eliminar
document.addEventListener('submit', (evento) => {
    const mensaje = evento.target.dataset.confirmar;
    if (mensaje && !window.confirm(mensaje)) {
        evento.preventDefault();
    }
});

// Reabrir el modal que tuvo errores de validación
document.querySelectorAll('dialog[data-reabrir="1"]').forEach((dialog) => dialog.showModal());
// ===================== Menú lateral en celular =====================
const sidebar = document.getElementById('sidebar');
const sidebarFondo = document.getElementById('sidebar-fondo');
const abrirMenu = document.getElementById('abrir-menu');

function menu(abierto) {
    if (!sidebar) return;
    sidebar.classList.toggle('-translate-x-full', !abierto);
    sidebarFondo.classList.toggle('hidden', !abierto);
    abrirMenu?.setAttribute('aria-expanded', String(abierto));
    document.body.classList.toggle('overflow-hidden', abierto);
}

abrirMenu?.addEventListener('click', () => menu(true));
document.getElementById('cerrar-menu')?.addEventListener('click', () => menu(false));
sidebarFondo?.addEventListener('click', () => menu(false));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') menu(false); });

// Al tocar un enlace del menú en celular, se cierra
sidebar?.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => {
    if (window.innerWidth < 1024) menu(false);
}));

// Si agrandas la ventana con el menú abierto, se limpia el estado
window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { if (e.matches) menu(false); });

// Abrir un modal al cargar la página (por ejemplo, "Registrar intervención" desde la ficha)
document.querySelectorAll('[data-abrir-al-cargar]').forEach((boton) => abrirModal(boton));
