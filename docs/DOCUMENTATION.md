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

## 3. Panduan Admin
| Halaman | Fungsi |
|---|---|
| `/admin/login` | Masuk sebagai admin |
| `/admin` | Pendapatan, jumlah pesanan, menu terlaris, dan stok (hari ini, 7 hari, 30 hari) |
| `/admin/order` | Daftar pesanan, filter, dan ubah status |
| `/admin/antrian` | Antrian hari ini |
| `/admin/menus` | Tambah, ubah, hapus menu, stok, dan pilihan tambahan |

Menu yang sudah pernah dipesan tidak bisa dihapus. Atur stoknya menjadi 0.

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
```mermaid
erDiagram
    categories ||--o{ menus : memiliki
    menus ||--o{ option_groups : memiliki
    option_groups ||--o{ option_choices : berisi
    sales_channels ||--o{ orders : menerima
    promos |o--o{ orders : dipakai
    orders ||--o{ order_details : berisi
    menus ||--o{ order_details : dipesan
    order_details ||--o{ order_customizations : memiliki
    orders ||--o| payments : dibayar
    orders ||--o{ reviews : diulas
```

Tabel `admins` menyimpan akun admin. Tabel `loyalties` menyimpan stempel berdasarkan nomor HP. Keranjang disimpan di session, bukan di tabel khusus.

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
Jalankan `php artisan test`. Tes di `tests/Feature` mencakup login admin, menu dan pilihan tambahan, status pesanan, keranjang, checkout, loyalty, antrian, dan ulasan.

## 9. Konfigurasi
Salin `.env.example` menjadi `.env`. Gunakan `APP_TIMEZONE=Asia/Jakarta` agar nomor antrian berganti pada tengah malam WIB.

## 10. Batasan Saat Ini
- Pembayaran langsung dicatat `paid`, tanpa verifikasi ke penyedia pembayaran.
- Route konfirmasi pembayaran belum memiliki method di controller.
