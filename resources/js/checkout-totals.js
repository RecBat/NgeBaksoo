import { formatRupiah } from './currency';

export function updateTotals() {
    const total = document.querySelector('[data-order-total]');
    const form = document.getElementById('checkout-form');
    if (!total || !form) return;

    const delivery = form.elements.type?.value === 'delivery';
    const rewardInput = form.elements.used_reward;
    const rewardOn = Boolean(rewardInput?.checked) && !rewardInput.closest('[data-loyalty-reward]')?.hidden;

    const subtotal = Number(total.dataset.subtotal);
    const fee = delivery ? Number(total.dataset.fee) : 0;
    const discount = Number(delivery ? total.dataset.deliveryDiscount : total.dataset.discount);
    const reward = rewardOn ? Number(total.dataset.reward) : 0;

    total.textContent = formatRupiah(Math.max(0, subtotal + fee - discount - reward));

    const show = (selector, on) => {
        const row = document.querySelector(selector);
        if (row) row.hidden = !on;
    };
    show('[data-fee-row]', delivery);
    show('[data-reward-row]', rewardOn);
    show('[data-discount-row]', discount > 0);

    const discountValue = document.querySelector('[data-discount-value]');
    if (discountValue) discountValue.textContent = formatRupiah(discount);
}