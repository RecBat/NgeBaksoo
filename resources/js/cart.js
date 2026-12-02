import { formatRupiah } from './currency';
import { updateCartCount } from './cart-count';

const cart = document.querySelector('[data-cart]');
if (cart) {
    const checkout = cart.querySelector('[data-cart-checkout]');
    const pending = new Map();
    let timer;
    let saving = false;

    const isBusy = () => saving || pending.size > 0;

    const feedback = (line, message, error = false) => {
        const status = line.querySelector('[data-quantity-feedback]');
        status.textContent = message;
        status.toggleAttribute('data-error', error);
    };

    const save = async () => {
        if (saving || !pending.size) return;

        const [form, value] = pending.entries().next().value;
        const input = form.elements.qty;
        const line = form.closest('[data-cart-line]');
        pending.delete(form);
        saving = true;

        try {
            if (value !== Number(form.dataset.savedQuantity)) {
                const body = new FormData(form);
                body.set('qty', value);
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    body,
                });
                if (response.status === 422) {
                    const validation = await response.json();
                    throw new Error(validation.errors.qty?.[0] ?? validation.message);
                }
                if (!response.ok) throw new Error('Jumlah belum bisa disimpan. Coba lagi.');

                const result = await response.json();
                form.dataset.savedQuantity = result.qty;
                line.querySelector('[data-cart-line-total]').textContent = formatRupiah(result.lineTotal);
                updateCartCount(result.cartCount);
                cart.querySelector('[data-cart-summary]').innerHTML = result.summary;
                cart.querySelector('[data-cart-stock]').innerHTML = result.stock;
                checkout.hidden = !result.canCheckout;
            }

            if (!pending.has(form) && input.valueAsNumber === value) {
                feedback(line, 'Jumlah diperbarui.');
            }
        } catch (error) {
            if (!pending.has(form)) {
                if (input.valueAsNumber === value) {
                    input.value = form.dataset.savedQuantity;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
                feedback(line, error instanceof TypeError ? 'Jumlah belum bisa disimpan. Coba lagi.' : error.message, true);
            }
        } finally {
            saving = false;
            if (pending.size && !timer) void save();
            if (!isBusy()) checkout?.removeAttribute('aria-disabled');
        }
    };

    const queue = (form) => {
        if (!form.reportValidity()) return;

        pending.set(form, form.elements.qty.valueAsNumber);
        checkout?.setAttribute('aria-disabled', 'true');
        feedback(form.closest('[data-cart-line]'), 'Menyimpan jumlah…');
        clearTimeout(timer);
        timer = setTimeout(() => {
            timer = undefined;
            void save();
        }, 220);
    };

    cart.querySelectorAll('[data-cart-quantity]').forEach((form) => {
        form.addEventListener('quantity:step', () => queue(form));
        form.elements.qty.addEventListener('change', () => queue(form));
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            queue(form);
        });
    });

    cart.addEventListener('submit', (event) => {
        if (isBusy() && !event.target.matches('[data-cart-quantity]')) event.preventDefault();
    });

    cart.addEventListener('click', (event) => {
        if (isBusy() && event.target.closest('[data-cart-checkout]')) event.preventDefault();
    });
}
