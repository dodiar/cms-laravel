import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

/**
 * Progressive enhancement for admin navigation, SweetAlert2 delete confirmation,
 * and flash notifications (with full no-JS fallback preserved).
 */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggle = document.querySelector('[data-admin-nav-toggle]');
    const nav = document.querySelector('[data-admin-nav]');

    if (sidebar && toggle && nav) {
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
    }

    const confirmSoftDelete = (form, returnFocusTarget = null) => {
        const itemName = form.dataset.itemName || 'item ini';
        const itemType = form.dataset.itemType || 'item';

        Swal.fire({
            title: `Pindahkan ${itemType} ke trash?`,
            text: `"${itemName}" akan dipindahkan ke trash dan masih dapat dipulihkan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Pindahkan ke Trash',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d63939',
            focusCancel: true,
            returnFocus: !returnFocusTarget,
            didClose: () => {
                if (returnFocusTarget && typeof returnFocusTarget.focus === 'function') {
                    returnFocusTarget.focus();
                }
            },
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });
    };

    document.querySelectorAll('details.inline-confirm').forEach((details) => {
        const summary = details.querySelector('summary');
        const form = details.querySelector('form[data-confirm-delete]');

        if (!summary || !form) {
            return;
        }

        summary.addEventListener('click', (event) => {
            event.preventDefault();
            confirmSoftDelete(form, summary);
        });
    });

    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            const submitButton = form.querySelector('button[type="submit"]');
            confirmSoftDelete(form, submitButton);
        });
    });

    const flashElement = document.getElementById('admin-flash-data');
    if (flashElement) {
        const statusMessage = flashElement.dataset.status?.trim();
        const errorMessage = flashElement.dataset.error?.trim();

        if (statusMessage) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: statusMessage,
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true,
            });
        } else if (errorMessage) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: errorMessage,
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true,
            });
        }
    }
});
