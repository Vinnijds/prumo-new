import './password-toggle';
import './image-cropper';
import './address-chooser';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Mapa (Leaflet + OpenStreetMap): carregado só nas telas que abrem um mapa
window.loadMap = async () => {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    return L;
};

// Micro-interações globais ultraleves: barra de progresso na navegação e proteção contra duplo envio
(() => {
    let bar = null;
    let timer = null;

    const startProgress = () => {
        if (!bar) {
            bar = document.createElement('div');
            bar.className = 'nav-progress';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
        }
        clearTimeout(timer);
        bar.classList.remove('is-done');
        bar.classList.add('is-active');
        timer = setTimeout(() => bar?.classList.remove('is-active'), 8000);
    };

    const resetProgress = () => {
        clearTimeout(timer);
        if (bar) {
            bar.classList.remove('is-active');
            bar.classList.add('is-done');
        }
        document.querySelectorAll('button[data-submitting="1"]').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('data-submitting');
            btn.classList.remove('opacity-70', 'cursor-wait');
        });
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('tel:') || href.startsWith('mailto:') || href.startsWith('javascript:')) return;
        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
            startProgress();
        } catch {}
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.target === '_blank' || form.hasAttribute('data-no-loading')) return;
        startProgress();
        const submitter = event.submitter instanceof HTMLButtonElement ? event.submitter : form.querySelector('button[type="submit"], button:not([type])');
        if (submitter && !submitter.disabled && !submitter.hasAttribute('x-bind:disabled') && !submitter.hasAttribute(':disabled')) {
            submitter.dataset.submitting = '1';
            submitter.classList.add('opacity-70', 'cursor-wait');
            setTimeout(() => { submitter.disabled = true; }, 0);
        }
    });

    window.addEventListener('pageshow', resetProgress);
})();

Alpine.start();
