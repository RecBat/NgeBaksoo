export function enhanceQuantityControls(root) {
    root.querySelectorAll('[data-quantity]').forEach((quantity) => {
        const input = quantity.querySelector('input');
        const buttons = quantity.querySelectorAll('[data-quantity-step]');
        const min = Number(input.min);
        const max = input.max === '' ? Infinity : Number(input.max);

        const syncButtons = () => {
            const value = input.valueAsNumber;

            buttons.forEach((button) => {
                const step = Number(button.dataset.quantityStep);
                const atLimit = step < 0 ? !Number.isFinite(value) || value <= min : value >= max;
                button.setAttribute('aria-disabled', String(atLimit));
            });
        };

        buttons.forEach((button) => {
            button.hidden = false;
            button.addEventListener('click', () => {
                if (button.getAttribute('aria-disabled') === 'true') return;

                const step = Number(button.dataset.quantityStep);
                const value = input.valueAsNumber;
                const nextValue = Number.isFinite(value) ? Math.trunc(value) + step : min;
                input.value = Math.max(min, Math.min(nextValue, max));
                input.dispatchEvent(new Event('input', { bubbles: true }));
                quantity.dispatchEvent(new CustomEvent('quantity:step', { bubbles: true }));
            });
        });

        input.addEventListener('input', syncButtons);
        syncButtons();
    });
}

enhanceQuantityControls(document);
