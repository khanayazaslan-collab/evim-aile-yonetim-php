(() => {
    'use strict';

    const body = document.body;
    const nav = document.getElementById('site-nav');
    const menuToggle = document.querySelector('[data-action="open-nav"]');

    const closeNav = () => {
        body.classList.remove('nav-open');
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
    };

    const openNav = () => {
        body.classList.add('nav-open');
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'true');
        const closeButton = nav ? nav.querySelector('[data-action="close-nav"]') : null;
        if (closeButton) closeButton.focus();
    };

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-action]') : null;
        if (target) {
            const action = target.getAttribute('data-action');
            if (action === 'open-nav') openNav();
            if (action === 'close-nav') closeNav();
            if (action === 'dismiss') {
                const flash = target.closest('.flash');
                if (flash) flash.remove();
            }
            if (action === 'print') window.print();
        }

        const confirmTarget = event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
        if (confirmTarget && !window.confirm(confirmTarget.getAttribute('data-confirm') || 'Bu işlemi onaylıyor musunuz?')) {
            event.preventDefault();
            event.stopPropagation();
        }
    });

    document.addEventListener('change', (event) => {
        const target = event.target;
        if (target instanceof HTMLSelectElement && target.hasAttribute('data-auto-submit')) {
            const form = target.closest('form');
            if (form) form.submit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('nav-open')) closeNav();
    });

    if (nav) {
        nav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeNav);
        });
    }
})();
