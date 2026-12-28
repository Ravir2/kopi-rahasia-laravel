# Panduan Pembayaran QRIS Midtrans — Kopi Rahasia

Integrasi pembayaran online Kopi Rahasia menggunakan **`midtrans/midtrans-php` v2.6.2** (Midtrans Snap) sebagai **satu-satunya metode pembayaran QRIS**. Metode QRIS manual (gambar statis & upload bukti transfer) telah dinonaktifkan. Metode non-QRIS **Bayar di Kasir** tetap tersedia.

> **Keamanan:** Jangan pernah menuliskan Server Key, Client Key asli, atau isi `.env` ke source code, dokumentasi, maupun repository.

---

## 1. Alur Pembayaran QRIS Midtrans

1. Pelanggan memilih produk dan masuk ke halaman `/checkout`.
2. Pelanggan memilih metode **QRIS Midtrans** lalu menekan **Lanjutkan Pembayaran**.
3. Backend Laravel menghitung ulang seluruh harga dari database MySQL (tidak mempercayai nominal dari browser), menyimpan pesanan dengan status `pending`, dan membuat transaksi **Midtrans Snap**.
4. Pada `/orders/{order}/payment`, pelanggan menekan **Lanjutkan Pembayaran** untuk membuka popup/halaman pembayaran Midtrans Snap.
5. Pelanggan memilih **QRIS** pada halaman Midtrans dan membayar menggunakan aplikasi pembayaran yang mendukung QRIS.
6. Midtrans mengirim notifikasi server-to-server (webhook) ke `POST /webhooks/midtrans`, atau pelanggan/admin memeriksa status langsung melalui tombol **Cek Status Pembayaran** / **Sinkronkan Status Midtrans**.
7. Pesanan **hanya** berubah menjadi `paid` setelah status pembayaran sah dan terverifikasi dari Midtrans (`settlement` atau `capture` dengan `fraud_status = accept`).
8. Perubahan status pembayaran **tidak** mengubah `order_status` secara otomatis — admin memproses pesanan secara terpisah dari Panel Admin.

> Callback browser seperti `onSuccess` pada `snap.js` **tidak pernah** langsung mengubah pesanan menjadi `paid`. Callback tersebut hanya memicu pemeriksaan status resmi ke server Midtrans melalui backend Laravel.

---

## 2. Konfigurasi Sandbox

Atur variabel berikut di file `.env` server lokal Anda (ambil nilai asli dari **Midtrans Sandbox Dashboard → Settings → Access Keys**):

```env
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_MERCHANT_ID=<ISI_DARI_DASHBOARD_SANDBOX>
MIDTRANS_CLIENT_KEY=<CLIENT_KEY_SANDBOX>
MIDTRANS_SERVER_KEY=<SERVER_KEY_SANDBOX>

# Opsional: batasi channel tertentu. Kosongkan agar Midtrans menampilkan
# seluruh channel aktif pada akun Sandbox (termasuk QRIS).
# MIDTRANS_ENABLED_PAYMENTS=

# Defense-in-depth: setelah memverifikasi signature SHA-512 pada webhook,
# backend memanggil Transaction::status() untuk memastikan status resmi.
MIDTRANS_VERIFY_STATUS_ON_WEBHOOK=true
```

Catatan keamanan:
- `MIDTRANS_SERVER_KEY` **hanya** dibaca oleh backend PHP (`config/midtrans.php`) dan tidak pernah dikirim ke browser/JavaScript.
- Hanya `MIDTRANS_CLIENT_KEY` yang diteruskan ke atribut `data-client-key` script `snap.js`.
- Setelah mengubah `.env`, jalankan:
  ```powershell
  php artisan config:clear
  ```

---

## 3. Simulasi Pembayaran Sandbox

1. Pastikan akun Sandbox Midtrans memiliki channel **QRIS** aktif (**Midtrans Sandbox Dashboard → Settings → Payment Channels**).
2. Jalankan aplikasi Laravel lokal (Laragon virtual host atau `php artisan serve`).
3. Login sebagai pelanggan, tambahkan produk ke keranjang, lalu buka `/checkout`.
4. Pilih **QRIS Midtrans** dan klik **Lanjutkan Pembayaran**.
5. Pada `/orders/{order}/payment`, klik **Lanjutkan Pembayaran** untuk membuka Midtrans Snap, lalu pilih **QRIS**.
6. Buka **Midtrans Payment Simulator** (`https://simulator.sandbox.midtrans.com/`), pilih menu **QRIS**, masukkan URL/kode QR dari Snap, lalu lakukan simulasi pembayaran.
7. Periksa hasil:
   - Status pembayaran berubah menjadi **Lunas (`paid`)** setelah webhook diterima atau tombol **Cek Status Pembayaran** diklik.
   - `order_status` tetap **Menunggu Konfirmasi (`pending`)** sampai diproses admin di `/admin/orders/{order}`.
   - Jika transaksi dibiarkan kedaluwarsa (`expire`), dibatalkan (`cancel`), atau ditolak (`deny`), status pembayaran berubah menjadi **Gagal / Kedaluwarsa (`failed`)** dan pelanggan dapat menekan **Buat Transaksi Pembayaran Baru**.

---

## 4. Memeriksa Status Transaksi

- **Pelanggan**: klik tombol **Cek Status Pembayaran** pada `/orders/{order}/payment` atau `/orders/{order}`. Tombol ini memanggil `Midtrans\Transaction::status()` dari backend menggunakan `midtrans_order_id`.
- **Admin**: buka `/admin/orders/{order}` lalu klik **Sinkronkan Status Midtrans**, atau pantau seluruh transaksi di `/admin/payments` (**Riwayat Pembayaran**).
- Admin tidak memiliki tombol untuk mengubah pesanan QRIS Midtrans yang `pending` menjadi `paid` secara manual tanpa verifikasi gateway.

### Pemetaan Status Midtrans

| `transaction_status` | `fraud_status` | `payment_status` Internal |
|---|---|---|
| `settlement` | — | `paid` |
| `capture` | `accept` / kosong | `paid` |
| `capture` | `challenge` | `pending` (menunggu tinjauan) |
| `capture` | `deny` | `failed` |
| `pending` | — | `pending` |
| `expire` / `cancel` / `deny` | — | `failed` (dapat membuat transaksi baru) |

---

## 5. Konfigurasi Webhook & Keamanan Endpoint

- **URL Path**: `POST /webhooks/midtrans`
- **Route Name**: `webhooks.midtrans`
- **CSRF**: dikecualikan khusus path `webhooks/midtrans` di `bootstrap/app.php`.
- **Rate Limit**: `throttle:60,1`.

### Lapisan Verifikasi Keamanan
1. **Signature SHA-512** (`hash_equals()`): `sha512(order_id + status_code + gross_amount + server_key)`. Request tidak valid ditolak dengan `403`.
2. **Verifikasi Ulang API** (ketika `MIDTRANS_VERIFY_STATUS_ON_WEBHOOK=true`): memanggil `Transaction::status()` ke server Midtrans sebelum mengubah status lokal.
3. **Validasi Nominal**: `gross_amount` harus cocok dengan `orders.total_price` di database (`422` jika berbeda).
4. **Proteksi Idempotensi**: menggunakan `DB::transaction()` + `lockForUpdate()`. Notifikasi duplikat tidak menggandakan log atau mengubah `paid_at`, status `paid` tidak pernah diturunkan oleh notifikasi terlambat, dan notifikasi non-paid dari percobaan transaksi lama yang sudah diganti (`retry`) diabaikan.
5. **Pemisahan Status**: webhook hanya mengubah `payment_status` dan metadata Midtrans, bukan `order_status`.

### Pengujian Webhook di Lokal (HTTPS Tunnel)

Midtrans tidak dapat mengirim webhook ke `http://127.0.0.1:8000` atau `http://kopi-rahasia-laravel.test`. Gunakan tunnel HTTPS saat menguji webhook lokal:

```powershell
ngrok http 8000
```

Atau gunakan Cloudflare Tunnel (`cloudflared`), lalu atur **Payment Notification URL** di **Midtrans Sandbox Dashboard → Settings → Configuration**:

```text
https://<domain-tunnel-publik>/webhooks/midtrans
```

Tanpa tunnel publik, status pembayaran Sandbox tetap dapat disinkronkan melalui tombol **Cek Status Pembayaran** (pelanggan) atau **Sinkronkan Status Midtrans** (admin).

### Konfigurasi Webhook untuk Deployment

1. Pastikan domain produksi menggunakan **HTTPS** dengan sertifikat SSL valid dan dapat diakses publik tanpa basic auth / redirect.
2. Di **Midtrans Production Dashboard → Settings → Configuration → Payment Notification URL**, isi:
   ```text
   https://<domain-produksi-anda>/webhooks/midtrans
   ```
3. Pastikan firewall/WAF/CDN tidak memblokir request `POST` dari server Midtrans ke `/webhooks/midtrans`.
4. Jalankan `php artisan config:clear` dan `php artisan route:clear` (lalu cache ulang bila digunakan) setelah memperbarui `.env`.

---

## 6. Perbedaan Sandbox vs Production

| Aspek | Sandbox | Production |
|---|---|---|
| `MIDTRANS_IS_PRODUCTION` | `false` | `true` |
| Kredensial | Access Keys dari tab **Sandbox** | Access Keys dari tab **Production** (setelah verifikasi merchant disetujui) |
| URL `snap.js` | `https://app.sandbox.midtrans.com/snap/snap.js` | `https://app.midtrans.com/snap/snap.js` |
| Uang / Transaksi | Simulasi (tidak menarik dana nyata) | Transaksi finansial nyata |
| Pembayaran QRIS | Disimulasikan via Payment Simulator | Dibayar nyata via e-wallet / mobile banking |
| Dashboard Webhook | Sandbox → Settings → Configuration | Production → Settings → Configuration |
| Keamanan Server | Untuk pengembangan & pengujian | Wajib HTTPS, `APP_DEBUG=false`, backup DB rutin |

---

## 7. Kompatibilitas Data Lama

- Tabel `orders` dan `payment_proofs` **tidak dihapus** agar seluruh riwayat transaksi lama tetap aman.
- Pesanan lama dengan `payment_method = online` tetap tampil dengan label **QRIS Manual (Legacy)** pada halaman riwayat pelanggan dan admin secara read-only.
- File bukti pembayaran historis (jika ada) tetap dapat dilihat secara privat oleh pemilik pesanan dan admin melalui `/payment-proofs/{paymentProof}/file`, namun upload baru serta tombol Approve/Reject manual telah dihapus.
- Pesanan baru tidak dapat menggunakan metode `online` (ditolak validasi server).

---

## 8. Pengujian Otomatis

```powershell
php artisan test
```

Suite test (`tests/Feature/MidtransIntegrationTest.php` dan `tests/Feature/KopiRahasiaFeatureTest.php`) menggunakan fake `MidtransGateway` (tanpa memanggil API Midtrans sungguhan) untuk memverifikasi penghapusan QRIS manual, pembuatan Snap dari harga database, pencegahan spoofing callback browser & request pelanggan, penolakan signature tidak valid, pemetaan seluruh status Midtrans, idempotensi duplikat, retry ID unik, keamanan riwayat pesanan legacy, dan halaman admin/pelanggan.
