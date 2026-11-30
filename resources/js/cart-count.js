export function updateCartCount(count) {
    document.querySelectorAll('[data-cart-count]').forEach((label) => {
        label.textContent = count;
        if (label.hasAttribute('aria-label')) label.setAttribute('aria-label', count + ' item');
    });
}
