# Kopi Rahasia — Laravel 12 + MySQL

Aplikasi web coffee shop **Kopi Rahasia** hasil migrasi penuh dari aplikasi mobile Flutter + Firebase (`caffeeshop_app`) ke **Laravel 12 + MySQL 8 + Blade + Bootstrap 5**.

> Project Flutter lama (`C:\laragon\www\caffeeshop_app`) **tidak diubah atau dihapus**. Seluruh aset gambar yang relevan disalin ke `public/assets/`.

---

## 1. Persyaratan Sistem

- **PHP**: `>= 8.2` (disarankan **PHP 8.2.12** Laragon yang sudah mengaktifkan `pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `openssl`, `curl`, `intl`, `xml`, dan `zip`).
  > **Catatan Environment Laragon:** Jika menggunakan `php-8.2.35`, pastikan mengaktifkan ekstensi `extension=zip` di `php.ini` (Menu Laragon → PHP → Extensions → `zip`) agar export Excel `.xlsx` (`phpoffice/phpspreadsheet`) berjalan di web server Apache.
- **Database**: MySQL 8.x (`kopi_rahasia`)
- **Composer**: 2.x
- **Node.js & npm**: Node.js 18+ / 20+ (untuk build asset Vite `resources/js/app.js`)
- **Web Server Lokal**: Laragon (Apache / Nginx)

---

## 2. Instalasi & Konfigurasi Lokal (Laragon)

1. Clone repository lalu masuk ke folder proyek:
   ```powershell
   git clone https://github.com/Ravir2/kopi-rahasia-laravel.git
   cd kopi-rahasia-laravel
   ```
2. Install dependency PHP dan JavaScript:
   ```powershell
   composer install
   npm install
   npm run build
   ```
3. Jalankan **Start All** di Laragon (atau aktifkan Apache & MySQL 8), lalu buat database:
   ```sql
   CREATE DATABASE IF NOT EXISTS kopi_rahasia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Salin `.env.example` ke `.env`, lalu atur konfigurasi lokal (jangan pernah commit file `.env` ke Git):
   ```env
   APP_NAME="Kopi Rahasia"
   APP_URL=http://kopi-rahasia-laravel.test
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kopi_rahasia
   DB_USERNAME=root
   DB_PASSWORD=

   SEED_ADMIN_NAME="Admin Kopi Rahasia"
   SEED_ADMIN_EMAIL="admin@kopirahasia.test"
   SEED_ADMIN_PASSWORD="<ISI_PASSWORD_ADMIN_KUAT_MIN_8_KARAKTER>"

   # Midtrans Sandbox (gunakan credential milik Anda sendiri dari Midtrans Dashboard)
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_MERCHANT_ID=<ISI_DARI_DASHBOARD_SANDBOX>
   MIDTRANS_CLIENT_KEY=<CLIENT_KEY_SANDBOX>
   MIDTRANS_SERVER_KEY=<SERVER_KEY_SANDBOX>
   MIDTRANS_VERIFY_STATUS_ON_WEBHOOK=true
   ```
5. Jalankan perintah instalasi:
   ```powershell
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   ```
6. Reload Laragon agar virtual host otomatis terbentuk, lalu akses:
   - Virtual Host Laragon: `http://kopi-rahasia-laravel.test`
   - Atau via Artisan dev server:
     ```powershell
     php artisan serve
     ```
     Lalu buka `http://127.0.0.1:8000`.

> **Catatan Build Asset:** Folder `/public/build` diabaikan di Git agar artifact hasil build tidak mengotori repository. Pastikan selalu menjalankan `npm run build` saat instalasi lokal maupun deployment.

---

## 3. Akun Admin Awal

Akun administrator dibuat melalui `AdminSeeder` (registrasi publik **hanya** membuat akun `customer`).

- **Email default**: nilai `SEED_ADMIN_EMAIL` pada file `.env` (default: `admin@kopirahasia.test`).
- **Password awal**: nilai `SEED_ADMIN_PASSWORD` pada file `.env`.
- **Penting:** Segera ubah password admin melalui menu **Profil & Password** setelah login pertama kali.

---

## 4. Struktur Folder Utama

```text
app/
  Console/Commands/ImportFirebaseDataCommand.php   # Impor JSON Firestore ke MySQL
  Enums/                                            # UserRole, PaymentMethod, PaymentStatus, OrderStatus, PaymentProofStatus
  Http/Controllers/
    Auth/AuthController.php
    Customer/                                       # Catalog, Cart, Checkout, Order, Profile
    Admin/                                          # Dashboard, Product, Order, PaymentVerification, Report, User, Setting, ActivityLog
    LandingController.php
    PaymentProofFileController.php                  # Pengiriman file bukti bayar privat (Policy)
  Http/Middleware/                                  # EnsureUserHasRole, EnsureUserIsActive
  Http/Requests/                                    # Validasi server-side
  Models/                                           # User, Product, Order, OrderItem, PaymentProof, Setting, ActivityLog
  Policies/                                         # OrderPolicy, PaymentProofPolicy
  Services/                                         # CartService, OrderService, ProductImageService, ReportService, QrCodeService, ActivityLogger
  Support/Format.php                                # Formatter Rupiah & tanggal Indonesia
database/
  migrations/                                       # 7 tabel domain + tabel bawaan Laravel
  seeders/                                          # AdminSeeder, ProductSeeder (10 gambar Flutter), SettingSeeder
public/
  assets/                                           # Aset UI & 10 gambar produk dari Flutter
  css/kopi-rahasia.css                              # Tema Espresso, Cream, Gold, Accent
  js/kopi-rahasia.js                                # Toast, modal konfirmasi, preview gambar, stepper qty
resources/views/
  layouts/                                          # app.blade.php, admin.blade.php
  auth/                                             # login, register
  customer/                                         # home, products/show, cart, checkout, orders/*, profile
  admin/                                            # dashboard, products/*, orders/*, payments/*, reports/*, users/*, settings/*, activity_logs/*
storage/app/
  private/payment-proofs/                           # Penyimpanan privat bukti pembayaran
  firebase-import/                                  # Folder tempat file JSON export Firebase
tests/Feature/KopiRahasiaFeatureTest.php            # Pengujian otomatis PHPUnit
```

---

## 5. Ringkasan Fitur & Peningkatan Keamanan

### Pelanggan
- Landing page & katalog menu publik dengan pencarian, filter kategori, pengurutan, dan pagination.
- Registrasi & login dengan rate limiting (`throttle`), hashing password, CSRF protection, dan proteksi role (`role` tidak berada di `$fillable`).
- Keranjang session dengan validasi produk aktif dan **perhitungan ulang harga dari database** saat checkout (tidak mempercayai harga dari browser).
- Checkout via `DB::transaction()` dengan nomor pesanan unik (`KR-YYYYMMDD-XXXX`).
- Pembayaran **Bayar di Kasir** atau **QRIS Midtrans (Snap)** dengan verifikasi server-to-server (webhook SHA-512 & cek status API Midtrans). Lihat [docs/MIDTRANS_SANDBOX.md](docs/MIDTRANS_SANDBOX.md).
- Riwayat pesanan terisolasi per akun (`OrderPolicy`) dan pembatalan pesanan pending sebelum dibayar.
- Profil, ubah nama/nomor HP, dan ubah password.

### Admin Panel
- Dashboard dengan ringkasan KPI, grafik penjualan harian (7 hari) & bulanan (6 bulan), pesanan terbaru, dan antrean verifikasi bayar.
- Manajemen produk (CRUD, soft delete, aktif/nonaktif, 10 gambar bawaan Flutter + upload gambar baru dengan preview, aman dari penghapusan gambar yang masih dipakai).
- Manajemen pesanan dengan pencarian, multi-filter, pagination, validasi transisi status (`pending → preparing → completed` atau `cancelled`), dan pelunasan kasir.
- Riwayat pembayaran (read-only) untuk memantau transaksi Midtrans, pembayaran kasir, serta arsip bukti pembayaran legacy bila ada.
- Laporan penjualan harian, bulanan, dan tahunan (pendapatan hanya dari `payment_status = paid`), produk terlaris, serta **Export Excel (`.xlsx`)** dan **Export PDF**.
- Manajemen pengguna (cari, filter role, ubah role, aktif/nonaktif akun).
- Pengaturan informasi umum coffee shop & kontak (pengaturan QRIS manual telah dihapus).
- Audit log aktivitas admin dan pengguna.

---

## 6. Migrasi Data Firebase (Fase 7)

Aplikasi tidak lagi terhubung ke Firebase. Jika Anda memiliki export JSON dari Firestore (`users`, `products`, `orders`):

1. Letakkan file export ke `storage/app/firebase-import/`:
   - `users.json`
   - `products.json`
   - `orders.json`
2. Lakukan simulasi terlebih dahulu (`--dry-run` tidak menyimpan perubahan):
   ```powershell
   C:\laragon\bin\php\php-8.2.12-Win32-vs16-x64\php.exe artisan firebase:import `
     --users=storage/app/firebase-import/users.json `
     --products=storage/app/firebase-import/products.json `
     --orders=storage/app/firebase-import/orders.json `
     --dry-run
   ```
3. Jalankan impor sesungguhnya (tanpa `--dry-run`). Command bersifat **idempoten** menggunakan `legacy_firebase_uid` & `legacy_firebase_id` sehingga aman dijalankan ulang tanpa menduplikasi data.
4. **Catatan Password Akun Lama:** Firebase Auth menyimpan hash `scrypt` dengan salt khusus project yang tidak kompatibel langsung dengan `bcrypt` Laravel. Akun hasil impor diberi password acak dan flag `password_reset_required = true`. Sebelum login pertama, arahkan pengguna lama untuk melakukan reset password melalui admin atau fitur reset password email (jika SMTP telah dikonfigurasi).
5. Jangan hapus data Firebase sebelum seluruh jumlah record dan relasi di MySQL selesai diverifikasi.

---

## 7. Menjalankan Pengujian Otomatis

```powershell
C:\laragon\bin\php\php-8.2.12-Win32-vs16-x64\php.exe artisan test
```

Test mencakup registrasi & anti-eskalasi role, login redirect, RBAC admin/customer, CRUD produk & upload aman, cart & validasi produk aktif, checkout & perhitungan harga server-side, QRIS Midtrans Snap (mock), webhook signature SHA-512, validasi nominal/`order_id`/`currency`, idempotency, penghapusan QRIS manual, isolasi antar customer, arsip bukti pembayaran legacy read-only, validasi transisi status pesanan, laporan & export Excel (bebas formula injection)/PDF, security headers, kebijakan password min 8 karakter, logging keamanan, serta command `firebase:import`.

---

## 8. Backup Database MySQL

Backup rutin database `kopi_rahasia` melalui `mysqldump` Laragon:

```powershell
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe -u root kopi_rahasia > backup_kopi_rahasia_$(Get-Date -Format 'yyyyMMdd_HHmm').sql
```

Simpan file backup **di luar folder repository Git** dan di lokasi terpisah/terenkripsi dari server utama. Simpan juga salinan folder `storage/app/private/` dan `storage/app/public/` serta file `.env` secara terenkripsi.
