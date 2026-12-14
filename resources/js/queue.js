const card = document.querySelector('[data-queue]');

if (card && card.dataset.url) {
    const FINAL = ['done', 'cancelled'];
    const text = (selector, value) => {
        const el = card.querySelector(selector);
        if (el) el.textContent = value;
    };

    let timer = null;

    const tick = async () => {
        if (document.hidden) return;

        try {
            const response = await fetch(card.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;

            const { status, queue } = await response.json();

            if (status !== card.dataset.status) {
                window.location.reload();
                return;
            }

            if (queue) {
                text('[data-queue-ahead]', queue.ahead);
                text('[data-queue-eta]', queue.eta_minutes);
                text('[data-queue-now]', queue.now_serving ?? '-');
            }

            if (FINAL.includes(status)) clearInterval(timer);
        } catch (_) {
        }
    };

    if (!FINAL.includes(card.dataset.status)) {
        timer = setInterval(tick, 10000);
    }
}
