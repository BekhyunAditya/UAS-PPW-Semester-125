# Dokumentasi Kasus Debugging — KantinKuy

Dokumen ini merangkum 6 kasus *debugging* nyata (beserta gejala, akar penyebab, solusi kode, dan cara verifikasi) yang terjadi dan diselesaikan selama pengembangan **KantinKuy** sebagai referensi teknis tim dan bahan presentasi UAS.

---

## Kasus 1: Endpoint `/api/*` Mengembalikan HTML (`302 Redirect` / `404 HTML`) Saat Diuji Tanpa Header `Accept`

- **Gejala:** Ketika endpoint terproteksi seperti `POST /api/menus` atau `GET /api/me` dipanggil di Postman tanpa menyertakan header `Accept: application/json`, Laravel secara default melakukan `302 Found` redirect ke halaman HTML `/login` (atau menampilkan halaman error HTML untuk `404`/`422`).
- **Akar Penyebab:** Laravel memeriksa header `Accept` untuk menentukan apakah klien mengharapkan HTML atau JSON. Jika header tersebut kosong atau `*/*`, Laravel memperlakukannya seperti permintaan browser Web.
- **Solusi:**
  1. Membuat middleware `App\Http\Middleware\ForceJsonResponse` yang memaksa `$request->headers->set('Accept', 'application/json')`.
  2. Mendaftarkannya dengan `prepend` di grup middleware `api` pada `bootstrap/app.php` agar berjalan **sebelum** `auth:sanctum`.
  3. Menambahkan custom exception renderer di `bootstrap/app.php` agar `401`, `403`, `404`, `405`, dan `422` pada `/api/*` selalu memiliki format seragam (`status`, `message`, `errors`).
- **Verifikasi:** Request `[401] Uji ForceJsonResponse` di Postman Collection (tanpa `Authorization` dan tanpa `Accept`) tetap mengembalikan HTTP `401` dengan `Content-Type: application/json`.

---

## Kasus 2: Kode Antrean `#A001` Terpotong di URL Postman Karena Karakter `#`

- **Gejala:** Pemanggilan `GET /api/orders/#A001` di Postman atau browser hanya mengirim `GET /api/orders/` ke server sehingga terkena `404 Not Found` atau mengembalikan daftar semua order.
- **Akar Penyebab:** Sesuai spesifikasi RFC 3986 URL, tanda pagar (`#`) menandai awal *URL fragment* yang hanya diproses di sisi klien dan **tidak pernah dikirim ke server** kecuali di-encode menjadi `%23`.
- **Solusi:** Menambahkan normalisasi parameter di `OrderService::findByKode()`:
  ```php
  $normalized = '#' . strtoupper(ltrim(trim(urldecode($rawKode)), '#'));
  ```
  Dengan normalisasi ini, server mendukung **semua format sekaligus**: `GET /api/orders/A001`, `GET /api/orders/a001`, maupun `GET /api/orders/%23A001`.
- **Verifikasi:** Teruji di `RestApiTest::test_order_lifecycle_server_pricing_queue_status_and_cancellation_rules` dan request Postman `[200] Detail & Timeline Antrean`.

---

## Kasus 3: `ErrorException: Undefined array key "gambar"` Saat Admin Menambah Menu Tanpa Gambar

- **Gejala:** Saat pengujian otomatis `WebFlowTest::test_admin_dashboard_status_progression_and_menu_crud` mengirim request `POST /admin/menus` tanpa menyertakan field opsional `gambar`, server mengembalikan HTTP `500` dengan pesan:
  ```
  ErrorException: Undefined array key "gambar" in AdminMenuController.php:63
  ```
- **Akar Penyebab:** `StoreMenuRequest` menandai `gambar` sebagai `nullable`. Ketika field `gambar` sama sekali tidak dikirim dalam payload, array `$request->validated()` tidak memiliki key `'gambar'`. Mengakses `$validated['gambar'] ?: null` langsung di PHP 8.2 memicu `ErrorException`.
- **Solusi:** Mengubah akses array menjadi aman terhadap key yang tidak ada dengan operator *null coalescing*:
  ```php
  'gambar' => ($validated['gambar'] ?? null) ?: null,
  ```
- **Verifikasi:** Seluruh test pada `tests/Feature/WebFlowTest.php` langsung lulus (`OK`).

---

## Kasus 4: Token Sanctum Antar-User Tertukar dalam Satu Method Test PHPUnit

- **Gejala:** Saat menjalankan `RestApiTest` yang menguji beberapa token berbeda (Pembeli lalu Admin) dalam satu method test, request kedua memakai token Admin justru ditolak `403 Forbidden` seolah-olah masih dikenali sebagai Pembeli.
- **Akar Penyebab:** Di dalam satu proses pengujian PHPUnit, container Laravel bersifat *persistent* di sepanjang satu method test. Setelah guard `sanctum` me-resolve user dari request pertama (`pembeli`), hasil user tersebut di-cache di `AuthManager` untuk request berikutnya di method yang sama.
- **Solusi:** Membuat helper `asBearer(string $token)` di `RestApiTest` yang memanggil `$this->app['auth']->forgetGuards()` sebelum memasang header `Authorization: Bearer ...` baru:
  ```php
  private function asBearer(string $token): static
  {
      $this->app['auth']->forgetGuards();
      return $this->withHeader('Authorization', "Bearer {$token}");
  }
  ```
  *(Catatan: pada request HTTP nyata di produksi/Postman hal ini tidak terjadi karena setiap HTTP request berjalan pada siklus hidup terpisah.)*
- **Verifikasi:** `php vendor/bin/phpunit tests/Feature/RestApiTest.php` lulus `6 tests, 68 assertions`.

---

## Kasus 5: Risiko Manipulasi Harga Klien & Duplikasi Kode Antrean Harian (`#A001`)

- **Gejala Potensial:**
  1. Klien nakal dapat mengubah payload JavaScript/Postman dengan mengirim `total_harga: 100` atau `harga_satuan: 1`.
  2. Jika 2 pembeli menekan tombol checkout secara bersamaan pada milidetik yang sama, keduanya bisa mendapatkan kode antrean `#A001` yang sama.
- **Solusi Arsitektural:**
  1. `StoreOrderRequest` **hanya menerima `menu_id` dan `qty`** — field harga dari klien tidak pernah dibaca.
  2. Seluruh pembuatan `orders` dan `order_items` dibungkus dalam `DB::transaction()` di `OrderService::createOrder()`, membaca harga asli dari tabel `menus` dengan `lockForUpdate()`, dan menyimpan snapshot harga di `order_items.harga_satuan`.
  3. `Order::generateKodeAntrean()` menggunakan tabel khusus **`daily_queue_counters`** (`tanggal` PK, `last_number`) dengan `insertOrIgnore()` + `lockForUpdate()` per tanggal (zona waktu `Asia/Jakarta`), diperkuat constraint `UNIQUE (kode_antrean, tanggal_pesan)`. Mekanisme ini menjamin nomor antrean tetap unik meski dua pembeli checkout bersamaan pada order pertama hari itu.
  4. `OrderService::updateStatus()` dan `OrderService::cancelOrder()` juga dibungkus `DB::transaction()` + `Order::query()->lockForUpdate()` untuk mencegah *race condition* jika pembeli membatalkan pesanan tepat bersamaan dengan admin memajukan statusnya.
- **Verifikasi:** Request Postman `[201] Buat Pesanan #1` sengaja mengirim `total_harga: 100` dan `harga_satuan: 1`, lalu assert otomatis memastikan server tetap menghitung total asli dari tabel `menus`.

---

## Kasus 6: `SQLSTATE[23000]` Foreign Key Constraint Saat Menghapus Menu yang Sudah Pernah Dipesan

- **Gejala:** Jika tabel `order_items` memiliki foreign key `menu_id -> menus(id)` dengan `restrictOnDelete()`, penghapusan menu yang sudah pernah dipesan akan melempar error SQL `500 Integrity constraint violation` jika langsung memanggil `$menu->delete()`.
- **Akar Penyebab:** Database melindungi riwayat transaksi agar item pada pesanan lama tidak kehilangan referensi menunya.
- **Solusi:** Sebelum menghapus menu (baik di `MenuApiController@destroy` maupun `AdminMenuController@destroy`), lakukan pengecekan eksplisit:
  ```php
  if ($menu->orderItems()->exists()) {
      // API -> 409 Conflict | Web -> flash error message
  }
  ```
  Admin diarahkan menggunakan fitur **toggle `is_tersedia = false`** ("Habis") agar menu tidak muncul untuk dipesan tanpa merusak riwayat transaksi.
- **Verifikasi:** Teruji pada `RestApiTest` (`DELETE /api/menus/{id}` mengembalikan `409 Conflict` jika menu sudah dipakai di pesanan) dan `WebFlowTest`.
