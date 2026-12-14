import { updateTotals } from './checkout-totals';

const form = document.getElementById('checkout-form');
const field = form?.querySelector('[data-delivery-address]');

if (form && field) {
    const input = field.querySelector('textarea');

    const sync = () => {
        const delivery = form.elements.type.value === 'delivery';
        field.hidden = !delivery;
        input.required = delivery;
        input.disabled = !delivery;
        updateTotals();
    };

    form.querySelectorAll('input[name="type"]').forEach((radio) => radio.addEventListener('change', sync));
    sync();
}