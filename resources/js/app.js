import Alpine from 'alpinejs';

import './restaurant/editor';

import './products/products';
import './categories/categories';
import './modifiers/modifiers';
import './taxes/taxes';
window.Alpine = Alpine;

Alpine.start();

const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
function setSidebarOpen(open) {
    document.body.toggleAttribute('data-sidebar-open', open);
    sidebarToggle?.setAttribute('aria-expanded', String(open));
}
sidebarToggle?.addEventListener('click', () => setSidebarOpen(!document.body.hasAttribute('data-sidebar-open')));
document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => setSidebarOpen(false));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setSidebarOpen(false);
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/portal-sw.js').catch(error => {
            console.warn('No se pudo registrar el servicio del portal.', error);
        });
    });
}
