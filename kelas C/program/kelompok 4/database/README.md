# Database TripStay — Persiapan Integrasi Midtrans

Folder `selesai_data` berisi skrip database `db_tripstay` (MySQL / MariaDB) yang sudah disesuaikan untuk mendukung integrasi payment gateway **Midtrans** tanpa merusak tabel, kolom, dan data lama.

---

## 1. Daftar File di Folder `selesai_data`

| File | Fungsi | Kapan Digunakan |
| :--- | :--- | :--- |
| `schema.sql` | Skema lengkap 19 tabel `db_tripstay` (tabel `payments` sudah mendukung Midtrans). | Saat membuat database baru dari awal (*fresh install*). |
| `seed.sql` | Data awal (roles, users, villa, wisata, bookings, dan payments yang sudah selaras dengan skema baru). | Setelah menjalankan `schema.sql` pada database baru. |
| `migration_midtrans.sql` | Skrip `ALTER TABLE` untuk memperbarui tabel `payments` + sinkronisasi data lama. | Jika database `db_tripstay` sudah ada sebelumnya dan tidak ingin menghapus data lama. |
| `README.md` | Dokumentasi isi folder dan panduan menyambungkan database ke backend Midtrans. | Panduan implementasi backend. |

---

## 2. Langkah-Langkah Setup Database

### Opsi A: Database Baru (*Fresh Install*)
Jalankan secara berurutan di MySQL/MariaDB (phpMyAdmin, DBeaver, atau CLI):
1. Import / jalankan `schema.sql`
2. Import / jalankan `seed.sql`

### Opsi B: Database Sudah Ada
Jalankan `migration_midtrans.sql` pada database `db_tripstay` yang sudah berjalan.

---

## 3. Langkah-Langkah Menyambungkan ke Midtrans (Backend Laravel)

Struktur `db_tripstay` dirancang untuk backend **Laravel** (terlihat dari tabel `personal_access_tokens` untuk Laravel Sanctum). Berikut langkah-langkah menyambungkannya ke Midtrans:

### Langkah 1: Install SDK Resmi Midtrans di Laravel
Jalankan perintah berikut di root project Laravel Anda:
```bash
composer require midtrans/midtrans-php
```

### Langkah 2: Simpan Kredensial Midtrans di `.env` (Jangan di Database)
Tambahkan konfigurasi berikut ke file `.env` backend (ambil key dari **Midtrans Dashboard → Settings → Access Keys**):
```env
MIDTRANS_MERCHANT_ID=your_merchant_id
MIDTRANS_CLIENT_KEY=your_client_key
MIDTRANS_SERVER_KEY=your_server_key
MIDTRANS_IS_PRODUCTION=false
```
> **Penting:** Untuk testing gunakan mode Sandbox (`MIDTRANS_IS_PRODUCTION=false`). Jangan pernah menyimpan `Server Key` atau `Client Key` ke dalam tabel database.

Tambahkan juga mapping-nya di `config/midtrans.php` (atau `config/services.php`):
```php
<?php

return [
    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
];
```

### Langkah 3: Endpoint Pembuatan Transaksi (Generate Snap Token)
Saat customer melakukan checkout pada `bookings` (misal `POST /api/bookings/{booking}/pay`):
1. Ambil data booking dari tabel `bookings` (`id`, `booking_code`, `total_price`, `customer_id`, dll.) dan pastikan status booking masih `pending`.
2. Buat `midtrans_order_id` yang unik, misalnya:
   - Percobaan pertama: `TS-VL-261201-001` (atau `TS-VL-261201-001-1` agar konsisten mendukung retry).
   - Jika user bayar ulang (*retry*), gunakan suffix baru agar tidak ditolak Midtrans karena duplikat `order_id`.
3. Konfigurasi Midtrans di controller/service:
   ```php
   \Midtrans\Config::$serverKey = config('midtrans.server_key');
   \Midtrans\Config::$isProduction = config('midtrans.is_production');
   \Midtrans\Config::$isSanitized = true;
   \Midtrans\Config::$is3ds = true;
   ```
4. Panggil `\Midtrans\Snap::getSnapToken($params)` dengan `transaction_details`:
   - `order_id` → `midtrans_order_id`
   - `gross_amount` → `(int) $booking->total_price`
5. Simpan baris baru ke tabel `payments`:
   - `booking_id` = `$booking->id`
   - `midtrans_order_id` = `$midtransOrderId`
   - `amount` = `$booking->total_price`
   - `status` = `'pending'`
   - `transaction_status` = `'pending'`
   - `snap_token` = `$snapToken`
6. Kembalikan `snap_token` dan `client_key` ke frontend untuk membuka popup pembayaran Snap.

### Langkah 4: Endpoint Webhook / Notification Handler Midtrans
Buat endpoint `POST /api/midtrans/notification` (pastikan dikecualikan dari middleware auth/CSRF karena dipanggil oleh server Midtrans):

1. **Verifikasi Signature Key** (wajib untuk keamanan):
   ```php
   $expectedSignature = hash(
       'sha512',
       $request->order_id . $request->status_code . $request->gross_amount . config('midtrans.server_key')
   );

   if (!hash_equals($expectedSignature, (string) $request->signature_key)) {
       return response()->json(['message' => 'Invalid signature'], 403);
   }
   ```
2. **Cari record `payments`** berdasarkan `midtrans_order_id = $request->order_id`.
3. **Update kolom di tabel `payments`:**
   - `midtrans_transaction_id` ← `$request->transaction_id`
   - `payment_type` ← `$request->payment_type`
   - `transaction_status` ← `$request->transaction_status` (`pending`, `settlement`, `capture`, `expire`, `cancel`, `deny`, `refund`, `partial_refund`)
   - `fraud_status` ← `$request->fraud_status ?? null`
   - `payment_time` ← `$request->settlement_time ?? $request->transaction_time`
   - Sinkronkan kolom lama agar fitur existing tetap berjalan:
     - Jika `settlement` atau (`capture` dengan `fraud_status === 'accept'`):
       - `payments.status` = `'paid'`
       - `payments.pay_date` = `payment_time`
       - `bookings.status` = `'paid'` (atau `'confirmed'` sesuai alur bisnis Anda)
     - Jika `pending`:
       - `payments.status` = `'pending'`
     - Jika `expire`, `cancel`, atau `deny`:
       - `payments.status` = `'failed'`
     - Jika `refund` atau `partial_refund`:
       - `payments.status` = `'refunded'`
4. **Daftarkan URL Webhook** di **Midtrans Dashboard → Settings → Configuration → Payment Notification URL**, misalnya:
   `https://domain-anda.com/api/midtrans/notification`

---

## 4. Ringkasan Mapping Status (`payments` & `bookings`)

| `transaction_status` (Midtrans) | `payments.status` (Lama) | `bookings.status` (Disarankan) |
| :--- | :--- | :--- |
| `pending` | `pending` | `pending` |
| `settlement` | `paid` | `paid` |
| `capture` (`fraud_status = accept`) | `paid` | `paid` |
| `capture` (`fraud_status = challenge`) | `pending` | `pending` |
| `expire` / `cancel` / `deny` | `failed` | `pending` (bisa retry) / `cancelled` |
| `refund` / `partial_refund` | `refunded` | `cancelled` |
