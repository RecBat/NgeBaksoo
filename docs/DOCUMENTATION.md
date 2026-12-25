# Dokumentasi NgeBaksoo

## 1. Gambaran Umum
NgeBaksoo adalah aplikasi web pemesanan bakso berbasis Laravel 11. Pengguna terdiri dari:

- **Pelanggan:** memesan tanpa login.
- **Admin:** login untuk mengelola pesanan, menu, dan stok.

## 2. Panduan Pelanggan
1. Buka halaman utama, pilih menu, pilihan tambahan, jumlah, dan catatan.
2. Buka **Keranjang** (`/cart`), ubah jumlah atau masukkan kode promo.
3. Di **Checkout**, isi nama, nomor HP, jenis pesanan, dan metode pembayaran (QRIS, tunai, transfer). Alamat wajib untuk pesanan antar.
4. Pantau status dan nomor antrian di halaman pesanan (`/order/{kode}`).
5. Setelah pesanan selesai, beri rating 1–5 dan komentar.

![Checkout](screenshot/checkout-mobile.png)

## 3. Panduan Admin
| Halaman | Fungsi |
|---|---|
| `/admin/login` | Masuk sebagai admin |
| `/admin` | Pendapatan, jumlah pesanan, menu terlaris, dan stok (hari ini, 7 hari, 30 hari) |
| `/admin/order` | Daftar pesanan, filter, dan ubah status |
| `/admin/antrian` | Antrian hari ini |
| `/admin/menus` | Tambah, ubah, hapus menu, stok, dan pilihan tambahan |

Menu yang sudah pernah dipesan tidak bisa dihapus, termasuk jika pesanannya dibatalkan, karena riwayat pesanan tetap disimpan. Untuk berhenti menjualnya, atur stok menjadi 0.

![Daftar pesanan admin](screenshot/admin-orders-desktop.png)

## 4. Alur Pesanan
```mermaid
stateDiagram-v2
    [*] --> new
    new --> processing
    processing --> ready
    ready --> done
    new --> cancelled
    processing --> cancelled
    ready --> cancelled
```

Jika pesanan dibatalkan, stok dikembalikan, begitu juga stempel yang dipakai untuk reward.

## 5. Aturan Bisnis
- **Ongkir:** Rp10.000 untuk pesanan antar.
- **Antrian:** `IN` (makan di tempat), `UP` (ambil sendiri), `DO` (antar). Nomor dimulai lagi dari 1 setiap hari.
- **Estimasi:** (jumlah antrian di depan + 1) × 5 menit.
- **Loyalty:** 1 stempel per pesanan selesai. 10 stempel bisa ditukar potongan senilai satu item termurah di keranjang.
- **Promo:** `HEMAT1212` diskon 10% (min. belanja Rp30.000), `GRATISONGKIR` gratis ongkir.
- **Stok:** dicek ulang saat checkout dan dikurangi setelah pesanan dibuat.

## 6. Database
![ERD NgeBaksoo](screenshot/erd.png)

Keranjang disimpan di session, bukan di tabel khusus.

## 7. Struktur Kode
| Lokasi | Isi |
|---|---|
| `routes/web.php` | Daftar URL |
| `app/Http/Controllers` | Penanganan request (admin di folder `Admin`) |
| `app/Services` | Logika keranjang, antrian, dan loyalty |
| `app/Models` | Model database |
| `resources/views` | Tampilan Blade |
| `tests/Feature` | Pengujian fitur |

## 8. Pengujian
Pengujian manual lewat website:

| Fitur | Cara mengetes | Hasil yang diharapkan |
|---|---|---|
| Menu dan keranjang | Pilih menu, pilihan tambahan, jumlah, dan catatan, lalu tambah ke keranjang | Item dan harga sesuai pilihan |
| Stok | Masukkan jumlah melebihi stok, lalu lanjut checkout | Pesanan tidak bisa melebihi stok |
| Promo | Pakai `HEMAT1212` dengan belanja di bawah dan di atas Rp30.000 | Diskon 10% hanya jika belanja minimal terpenuhi |
| Gratis ongkir | Pakai `GRATISONGKIR` pada pesanan antar | Ongkir Rp10.000 terpotong |
| Checkout | Kosongkan data wajib, lalu pilih antar tanpa alamat | Muncul pesan validasi |
| Antrian | Buat pesanan, lalu buka `/antrian` | Nomor antrian sesuai jenis pesanan |
| Login admin | Coba kata sandi salah, lalu yang benar | Hanya data yang benar bisa masuk |
| Status pesanan | Ubah `new` → `processing` → `ready` → `done` | Status di halaman pelanggan ikut berubah |
| Pembatalan | Batalkan pesanan yang belum selesai | Stok menu kembali |
| Kelola menu | Tambah menu dengan foto, ubah stok, lalu hapus menu yang pernah dipesan | Perubahan tampil; menu yang pernah dipesan tidak terhapus |
| Loyalty | Selesaikan 10 pesanan dengan nomor HP yang sama | Reward bisa dipakai |
| Ulasan | Beri ulasan setelah status `done`, lalu ulas menu yang sama lagi | Ulasan pertama tersimpan, yang kedua tidak bisa |

## 9. Konfigurasi .env
Jika cp dan copy tetap tidak bisa, Salin `.env.example` menjadi `.env`, buat database MySQL sesuai `DB_DATABASE`, lalu jalankan `php artisan key:generate`.

```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
# APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ngebaksoo
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"
```

## 10. Batasan Saat Ini
- Pembayaran langsung dicatat `paid`, tanpa verifikasi ke penyedia pembayaran.
