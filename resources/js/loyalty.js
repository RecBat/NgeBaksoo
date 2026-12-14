import { formatRupiah } from './currency';

const root = document.querySelector('[data-loyalty]');
if (root) {
    const form = root.closest('form');
    const phoneInput = form.elements.cust_phone;
    const status = root.querySelector('[data-loyalty-status]');
    const card = root.querySelector('[data-stamp-card]');
    const reward = root.querySelector('[data-loyalty-reward]');
    const rewardInput = reward.querySelector('input');
    const totalEl = document.querySelector('[data-order-total]');
    const rewardRow = document.querySelector('[data-reward-row]');
    const target = Number(root.dataset.target);
    const validPhone = /^(\+?62|0)8\d{7,12}$/;
    let timer;
    let controller;

    const setStamps = (count) => {
        const filled = Math.min(count, target);
        card.querySelectorAll('.stamp-card__slot').forEach((slot, index) => {
            const on = index < filled;
            slot.toggleAttribute('data-filled', on);
            slot.textContent = on ? '✓' : String(index + 1);
        });
        card.setAttribute('aria-label', `${filled} dari ${target} stempel`);
    };

    const syncTotals = () => {
        if (!totalEl || !rewardRow) return;
        const applied = rewardInput.checked && !reward.hidden;
        rewardRow.hidden = !applied;
        const base = Number(totalEl.dataset.base);
        const discount = Number(totalEl.dataset.reward);
        totalEl.textContent = formatRupiah(applied ? Math.max(0, base - discount) : base);
    };

    const reset = (message) => {
        setStamps(0);
        status.textContent = message;
        reward.hidden = true;
        rewardInput.checked = false;
        syncTotals();
    };

    const render = ({ stamps, can_redeem: canRedeem }) => {
        setStamps(stamps);
        status.textContent = canRedeem
            ? `Kamu punya ${stamps} stempel. Hadiah siap dipakai!`
            : `Stempelmu ${stamps} dari ${target}. Kurang ${target - stamps} lagi untuk hadiah.`;
        reward.hidden = !canRedeem;
        if (!canRedeem) rewardInput.checked = false;
        syncTotals();
    };

    const check = async () => {
        controller?.abort();
        const phone = phoneInput.value.replace(/[\s\-().]/g, '');

        if (!phone) return reset('Masukkan nomor telepon untuk melihat stempelmu.');
        if (!validPhone.test(phone)) return reset('Nomor telepon belum lengkap.');

        controller = new AbortController();
        status.textContent = 'Mengecek stempel…';

        try {
            const response = await fetch(`${root.dataset.url}?${new URLSearchParams({ phone })}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (response.status === 429) throw new Error('Terlalu sering mengecek. Tunggu sebentar lalu coba lagi.');
            if (!response.ok) throw new Error('Stempel belum bisa dicek. Pesanan tetap bisa dibuat.');
            render(await response.json());
        } catch (error) {
            if (error.name === 'AbortError') return;
            reset(error.message);
        }
    };

    phoneInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(check, 450);
    });
    phoneInput.addEventListener('blur', () => {
        clearTimeout(timer);
        check();
    });
    rewardInput.addEventListener('change', syncTotals);

    if (phoneInput.value) check();
}