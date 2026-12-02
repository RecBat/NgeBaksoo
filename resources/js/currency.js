const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

export function formatRupiah(amount) {
    return 'Rp' + rupiah.format(amount);
}
