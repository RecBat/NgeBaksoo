# NgeBaksoo

NgeBaksoo adalah sistem pemesanan berbasis web untuk usaha bakso. Pelanggan bisa memesan tanpa akun, dan penjual mengelola pesanan, menu, serta stok lewat panel admin.

## Yang bisa dicoba

- Melihat menu, menambah pilihan dan catatan, lalu mengelola keranjang.
- Memakai kode promo dan checkout untuk makan di tempat, ambil sendiri, atau antar, dengan QRIS, tunai, atau transfer.
- Melacak status pesanan dan nomor antrian harian, atau melihat layar antrian di `/antrian`.
- Mengumpulkan satu stempel tiap pesanan selesai dan menukar 10 stempel dengan reward.
- Memberi rating dan ulasan setelah pesanan selesai.
- Sebagai admin: melihat statistik penjualan, mengubah status pesanan, serta mengelola menu, pilihan tambahan, dan stok.

## Tentang pembayaran

Pembayaran masih simulasi: pesanan langsung tercatat lunas saat checkout, tanpa terhubung ke penyedia pembayaran.

**Dibuat dengan:** PHP 8.2+, Laravel 11, Blade, Bootstrap, Vite, dan SQLite.

## Menjalankan secara lokal

Siapkan PHP 8.2+, Composer, Node.js, dan npm.

```sh
git clone https://github.com/RecBat/NgeBaksoo.git
cd NgeBaksoo
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Jawab **yes** jika diminta membuat database SQLite. Setelah itu buka [localhost:8000](http://localhost:8000).

## Akun admin demo

Hanya untuk pengembangan lokal. Ganti sebelum aplikasi dipasang di server.

| URL | Email | Kata sandi |
| --- | --- | --- |
| `/admin/login` | `admin@ngebaksoo.test.id` | `admin123` |

## Pengujian

```sh
php artisan test
```

## Dokumentasi

Panduan pengguna, alur pesanan, aturan bisnis, dan diagram database ada di [docs/DOCUMENTATION.md](docs/DOCUMENTATION.md).
