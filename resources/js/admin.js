/**
 * Minimal progressive enhancement for admin sidebar mobile toggle.
 */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggle = document.querySelector('[data-admin-nav-toggle]');
    const nav = document.querySelector('[data-admin-nav]');

    if (!sidebar || !toggle || !nav) {
        return;
    }

    sidebar.classList.add('is-js-ready');

    const setOpen = (isOpen) => {
        nav.classList.toggle('is-open', isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        setOpen(!expanded);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 960 && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
        }
    });
});
