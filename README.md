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

**Dibuat dengan:** PHP 8.2+, Laravel 11, Blade, Bootstrap, Vite, dan MySQL.

## Tentang demo

Aplikasi ini dijalankan secara lokal dengan data contoh dari seeder (menu, promo, dan akun admin). Nama dan pesanan pada screenshot hanya contoh.

## Screenshot

| Menu | Status pesanan |
| --- | --- |
| ![Menu di ponsel](docs/screenshot/menu-mobile.png) | ![Status pesanan di ponsel](docs/screenshot/order-mobile.png) |

| Dasbor admin |
| --- |
| ![Dasbor admin di desktop](docs/screenshot/dashboard-desktop.png) |

[Lihat tampilan menu di desktop](docs/screenshot/menu-desktop.png)

## Menjalankan secara lokal

Gunakan PHP 8.2+, Composer, Node.js, npm, dan MySQL. Buat database `ngebaksoo`, lalu pasang dependensi:

```sh
composer install
npm ci
```

Siapkan file konfigurasi:

```sh
cp env.example .env
```

Jika perintah `cp` tidak bisa digunakan (misalnya di Command Prompt Windows), gunakan:

```bat
copy env.example .env
```

Siapkan kunci aplikasi dan database:

```sh
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Jika database belum dibuat, pilih **Yes** saat `php artisan migrate --seed` menanyakan apakah database ingin dibuat. Pastikan server MySQL sudah berjalan.

Jalankan aplikasi:

```sh
npm run build
php artisan serve
```

Buka [localhost:8000](http://localhost:8000).

## Akun admin demo

Hanya untuk pengembangan lokal. Ganti sebelum aplikasi dipasang di server.

| URL | Email | Kata sandi |
| --- | --- | --- |
| `/admin/login` | `admin@ngebaksoo.test.id` | `admin123` |

## Dokumentasi

Panduan pengguna, alur pesanan, aturan bisnis, dan diagram database ada di :
- Versi lengkap (PDF): [Dokumentasi-NgeBaksoo.pdf](docs/Dokumentasi-NgeBaksoo.pdf)
- Versi Markdown: [DOCUMENTATION.md](docs/DOCUMENTATION.md)
