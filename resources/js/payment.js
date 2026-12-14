const form = document.getElementById('checkout-form');
const dialog = form?.querySelector('[data-payment-dialog]');

// QR boongan (bukan QR sungguhan): pola acak tetap dengan tiga kotak penanda di sudut.
function dummyQr(size = 25) {
    let seed = 20261214;
    const rand = () => (seed = (seed * 1664525 + 1013904223) % 4294967296) / 4294967296;
    const corners = [[0, 0], [size - 7, 0], [0, size - 7]];
    let path = '';

    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            let dark = null;
            for (const [ox, oy] of corners) {
                const dx = x - ox;
                const dy = y - oy;
                if (dx < -1 || dx > 7 || dy < -1 || dy > 7) continue;
                dark = dx >= 0 && dx <= 6 && dy >= 0 && dy <= 6
                    && (dx === 0 || dx === 6 || dy === 0 || dy === 6 || (dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4));
            }
            dark ??= rand() > 0.5;
            if (dark) path += `M${x} ${y}h1v1h-1z`;
        }
    }

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 -2 ${size + 4} ${size + 4}" aria-hidden="true" focusable="false">`
        + `<rect x="-2" y="-2" width="${size + 4}" height="${size + 4}" fill="#fff"/><path d="${path}" fill="#000"/></svg>`;
}

if (form && dialog) {
    const qr = dialog.querySelector('[data-dummy-qr]');
    if (qr) qr.innerHTML = dummyQr();

    // Tampilkan detail (QR / rekening) sesuai metode yang dipilih; tunai tidak punya detail.
    const syncDetail = () => {
        const method = form.elements.method?.value;
        dialog.querySelectorAll('[data-payment-detail]').forEach((detail) => {
            detail.hidden = detail.dataset.paymentDetail !== method;
        });
    };
    dialog.addEventListener('change', syncDetail);
    syncDetail();

    // Browser lama tanpa <dialog>: tampilkan langkah pembayaran langsung di halaman.
    if (typeof dialog.showModal !== 'function') {
        dialog.setAttribute('open', '');
    } else {
        const total = dialog.querySelector('[data-payment-total]');
        const close = dialog.querySelector('[data-dialog-close]');
        const title = dialog.querySelector('#payment-title');
        let opener;
        let submitting = false;

        // Langkah 1: "Buat pesanan" hanya membuka pilihan metode pembayaran.
        // Validasi bawaan form sudah jalan sebelum event submit ini. Enter di input memakai
        // tombol konfirmasi sebagai submitter, jadi dialog harus terbuka dulu baru dianggap konfirmasi.
        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            if (dialog.open && dialog.contains(event.submitter)) {
                submitting = true;
                return;
            }

            event.preventDefault();
            opener = dialog.contains(event.submitter)
                ? document.querySelector('button[type="submit"][form="checkout-form"]')
                : event.submitter;
            total.textContent = document.querySelector('[data-order-total]')?.textContent ?? '';
            dialog.showModal();
            title.focus({ preventScroll: true });
        });

        close.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => opener?.focus({ preventScroll: true }));

        // Kembali lewat tombol back: jangan tertahan di status "mengirim".
        window.addEventListener('pageshow', () => { submitting = false; });
    }
}