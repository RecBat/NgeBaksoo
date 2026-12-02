import { formatRupiah } from './currency';

export function enhanceItemCustomizer(form) {
    const basePrice = Number(form.dataset.basePrice);
    const quantity = form.elements.qty;
    const total = form.querySelector('[data-item-total]');

    const update = () => {
        const extras = [...form.querySelectorAll('[data-extra-price]:checked')]
            .reduce((sum, choice) => sum + Number(choice.dataset.extraPrice), 0);

        total.textContent = quantity.validity.valid
            ? formatRupiah((basePrice + extras) * quantity.valueAsNumber)
            : '—';
    };

    form.addEventListener('input', update);
    form.querySelector('[data-item-base]').hidden = true;
    form.querySelector('[data-item-estimate]').hidden = false;
    update();
}

document.querySelectorAll('[data-item-customizer]').forEach(enhanceItemCustomizer);
