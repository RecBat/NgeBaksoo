import { updateCartCount } from './cart-count';
import { enhanceItemCustomizer } from './item-customizer';
import { enhanceQuantityControls } from './quantity';

const dialog = document.querySelector('[data-item-dialog]');

if (dialog && typeof dialog.showModal === 'function') {
    document.querySelectorAll('[data-open-item]').forEach((link) => link.setAttribute('aria-haspopup', 'dialog'));

    const content = dialog.querySelector('[data-dialog-content]');
    const close = dialog.querySelector('[data-dialog-close]');
    const feedback = document.querySelector('[data-item-feedback]');
    const feedbackText = feedback.querySelector('[data-item-added-message]');
    let opener;
    let position;
    let loading;
    let saving = false;

    const load = async (link) => {
        opener = link;
        position = { left: window.scrollX, top: window.scrollY };
        const request = new AbortController();
        loading = request;

        const status = document.createElement('p');
        status.className = 'section-caption';
        status.setAttribute('role', 'status');
        status.textContent = 'Memuat pilihan menu…';
        content.replaceChildren(status);
        dialog.showModal();

        try {
            const response = await fetch(link.href, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: request.signal,
            });
            if (!response.ok) throw new Error();

            const data = await response.json();
            if (request.signal.aborted) return;
            content.innerHTML = data.html;
            content.scrollTop = 0;
            dialog.setAttribute('aria-labelledby', 'item-title');
            content.querySelector('#item-title').focus({ preventScroll: true });

            const form = content.querySelector('[data-item-customizer]');
            if (form) {
                enhanceQuantityControls(form);
                enhanceItemCustomizer(form);
            }
        } catch {
            if (request.signal.aborted) return;
            status.textContent = 'Pilihan menu belum bisa dimuat.';
            const fallback = document.createElement('a');
            fallback.className = 'text-link';
            fallback.href = link.href;
            fallback.textContent = 'Buka halaman menu ini';
            status.after(fallback);
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-open-item]');
        if (!link || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        if (dialog.open) return;
        feedback.hidden = true;
        void load(link);
    });

    dialog.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-item-customizer]')) return;
        event.preventDefault();
        if (saving) return;

        const inputError = form.querySelector('[data-item-submit-error]');
        const submit = form.querySelector('button[type="submit"]');
        const label = submit.textContent;
        const body = new FormData(form);
        inputError.hidden = true;
        saving = true;
        close.disabled = true;
        submit.disabled = true;
        submit.textContent = 'Menambahkan…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body,
            });

            if (response.status === 422) {
                const validation = await response.json();
                throw new Error(Object.values(validation.errors).flat().join(' '));
            }
            if (!response.ok) throw new Error('Pesanan belum bisa dikonfirmasi. Periksa keranjang sebelum mencoba lagi.');

            const result = await response.json();
            updateCartCount(result.cartCount);
            feedback.hidden = false;
            feedbackText.textContent = result.message;

            if (result.remaining === 0) {
                const card = opener.closest('.menu-card');
                opener.closest('[data-item-action]').hidden = true;
                card.querySelector('[data-item-unavailable]').hidden = false;
            }

            dialog.close();
        } catch (error) {
            inputError.hidden = false;
            inputError.textContent = error instanceof TypeError
                ? 'Pesanan belum bisa dikonfirmasi. Periksa keranjang sebelum mencoba lagi.'
                : error.message;
            inputError.focus({ preventScroll: true });
        } finally {
            saving = false;
            close.disabled = false;
            submit.disabled = false;
            submit.textContent = label;
        }
    });

    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', (event) => {
        if (saving) event.preventDefault();
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        loading?.abort();
        dialog.removeAttribute('aria-labelledby');
        const target = opener?.closest('[hidden]') ? opener.closest('.menu-card') : opener;
        target?.focus({ preventScroll: true });
        if (position) window.scrollTo({ ...position, behavior: 'instant' });
    });

    feedback.querySelector('[data-dismiss-item-feedback]').addEventListener('click', () => {
        feedback.hidden = true;
        const target = opener?.closest('[hidden]') ? opener.closest('.menu-card') : opener;
        target?.focus({ preventScroll: true });
    });
}
