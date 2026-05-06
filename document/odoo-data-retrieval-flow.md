# Proses Pengambilan Data Odoo di Project

Dokumen ini menjelaskan alur pengambilan data dari Odoo, method yang terlibat, letak line penting, dan cara kerja OOP pada project ini.

## 1. Gambaran Umum Alur

1. Request masuk ke controller.
1. Controller menggunakan service `OdooService` (dependency injection).
1. `OdooService` melakukan autentikasi ke Odoo (`common.login`).
1. `OdooService` mengambil data produk (`object.execute_kw` dengan `search_read`).
1. Data dinormalisasi (`normalizeProduct`).
1. Data dikembalikan ke controller untuk ditampilkan sebagai JSON/view atau disinkronkan ke DB lokal.

## 1.1 Tabel Ringkasan Komponen

| Layer | File | Method Kunci | Peran |
| --- | --- | --- | --- |
| Config | `laravel-odoo/config/odoo.php` | return array config | Menyediakan URL, database, username, password/API key Odoo |
| Service | `laravel-odoo/app/Services/OdooService.php` | `authenticate()` | Login ke Odoo via `common.login` dan menyimpan UID |
| Service | `laravel-odoo/app/Services/OdooService.php` | `getProducts()` | Ambil data produk via `execute_kw` + `search_read` |
| Service | `laravel-odoo/app/Services/OdooService.php` | `jsonRpcCall()` | Menangani request/response JSON-RPC dan error Odoo |
| Service | `laravel-odoo/app/Services/OdooService.php` | `normalizeProduct()` | Normalisasi field produk agar konsisten |
| Controller | `laravel-odoo/app/Http/Controllers/ProductController.php` | `index()` | Orkestrasi ambil produk Odoo untuk view web |
| Controller | `laravel-odoo/app/Http/Controllers/ProductController.php` | `sync()` | Ambil data Odoo lalu sinkron ke DB lokal |
| Controller | `laravel-odoo/app/Http/Controllers/Api/ProductApiController.php` | `index()` | Menyediakan data produk Odoo sebagai response API |
| Service | `laravel-odoo/app/Services/ProductSyncService.php` | `sync()` | Upsert produk ke tabel lokal dengan `updateOrCreate()` |
| Model | `laravel-odoo/app/Models/Product.php` | Eloquent Model | Representasi data produk di database lokal |

## 1.2 Skema Alur Proses

```mermaid
flowchart TD
  A[Request ke Route] --> B[ProductController atau ProductApiController]
  B --> C[Call OdooService.getProducts]
  C --> D[authenticate]
  D --> E[jsonRpcCall: common.login]
  E --> F[UID tersimpan di property service]
  F --> G[jsonRpcCall: object.execute_kw search_read]
  G --> H[Data produk dari Odoo]
  H --> I[normalizeProduct]
  I --> J{Tujuan output}
  J --> K[Response View atau JSON]
  J --> L[ProductSyncService.sync]
  L --> M[Product.updateOrCreate ke DB lokal]
```

---

## 2. Lokasi File dan Method Utama

### A. Konfigurasi Koneksi Odoo

- File: `laravel-odoo/config/odoo.php`
- Fungsi: Menyediakan URL, database, username, dan password/API key dari environment.

Konfigurasi ini dibaca oleh constructor service Odoo.

### B. Service Utama Koneksi Odoo

- File: `laravel-odoo/app/Services/OdooService.php`

Method penting:

1. `__construct()` (sekitar line 18)

- Mengambil config Odoo:
  - `config('odoo.url')`
  - `config('odoo.db')`
  - `config('odoo.username')`
  - `config('odoo.password')`

1. `authenticate()` (sekitar line 27)

- Memanggil Odoo JSON-RPC:
  - service: `common`
  - method: `login`
  - args: `[db, username, password]`
- Menyimpan hasil UID ke property class: `$this->uid`.
- Jika gagal, throw `RuntimeException`.

1. `getProducts(int $limit = 500)` (sekitar line 43)

- Memastikan autentikasi lewat `authenticate()`.
- Memanggil Odoo JSON-RPC:
  - service: `object`
  - method: `execute_kw`
  - model: `product.product`
  - operation: `search_read`
- Mengambil field:
  - `id`, `name`, `list_price`, `qty_available`, `image_1920`, `barcode`, `default_code`, `categ_id`, `type`
- Hasil akhir diproses dengan `normalizeProduct()`.

1. `normalizeProduct(array $product)` (sekitar line 92)

- Normalisasi tipe data:
  - id ke int
  - harga/stok ke float
- Menangani nilai null/default.
- Menangani format kategori Odoo (`categ_id`) yang bisa berupa array tuple.

1. `jsonRpcCall(array $params)` (sekitar line 109)

- HTTP POST ke endpoint: `{$this->url}/jsonrpc`
- Payload JSON-RPC:
  - `jsonrpc: 2.0`
  - `method: call`
  - `params: ...`
- Validasi response:
  - Pastikan response array
  - Jika ada `error`, throw exception.

### C. Controller Pemakai OdooService

1. File: `laravel-odoo/app/Http/Controllers/ProductController.php`

- `index(OdooService $odoo)` (sekitar line 94)
  - Ambil data: `$odoo->getProducts(100)`
  - Menyiapkan data gambar base64 untuk view.
- `sync(OdooService $odoo, ProductSyncService $sync)` (sekitar line 116)
  - Ambil data dari Odoo: `$odoo->getProducts()`
  - Sinkronkan ke DB lokal via `ProductSyncService`.
- `analyze(...)` dan `analyzeView(...)` juga mengambil data Odoo sebelum dikirim ke Python service.

1. File: `laravel-odoo/app/Http/Controllers/Api/ProductApiController.php`

- `index(OdooService $odoo)` (sekitar line 29)
  - Ambil data Odoo, normalisasi untuk response API.
- `show(string $id, OdooService $odoo)` (sekitar line 67)
  - Ambil list produk dari Odoo, lalu cari berdasarkan `odoo_id`.

### D. Sinkronisasi Ke Database Lokal

- File: `laravel-odoo/app/Services/ProductSyncService.php`
- Method: `sync($products)` (line 8)
- Menggunakan `Product::updateOrCreate()` untuk upsert produk berdasarkan `odoo_id`.

### E. Model Lokal

- File: `laravel-odoo/app/Models/Product.php`
- Property `fillable`:
  - `odoo_id`, `name`, `price`, `stock`, `image`

---

## 3. Detail Proses Kerja OOP

### a) Encapsulation (Pembungkusan Data dan Perilaku)

`OdooService` menyimpan detail koneksi (`$url`, `$db`, `$username`, `$password`, `$uid`) sebagai state internal class, lalu menyediakan method publik:

- `authenticate()`
- `getProducts()`

Detail implementasi request JSON-RPC disembunyikan dalam method protected:

- `jsonRpcCall()`
- `normalizeProduct()`

Dampaknya: controller tidak perlu tahu detail payload JSON-RPC.

### b) Single Responsibility Per Class

- `OdooService`: fokus komunikasi ke Odoo.
- `ProductSyncService`: fokus sinkronisasi produk ke DB lokal.
- `PythonService`: fokus komunikasi ke service Python.
- `ProductController` dan `ProductApiController`: fokus orchestration request/response.

### c) Dependency Injection

Controller menerima dependency pada parameter method, contoh:

- `index(OdooService $odoo)`
- `sync(OdooService $odoo, ProductSyncService $sync)`

Laravel container otomatis membuat instance service yang dibutuhkan.

### d) Layered Architecture

- Presentation layer: Controller + View/API response.
- Service layer: `OdooService`, `ProductSyncService`, `PythonService`.
- Data layer: Eloquent model `Product`.

Ini membuat kode lebih mudah dirawat, diuji, dan dikembangkan.

### e) Error Handling Object-Oriented

`OdooService` melempar exception (`RuntimeException`) ketika response Odoo invalid atau auth gagal. Controller menangkap exception (`try/catch Throwable`) untuk menampilkan error yang ramah pengguna.

---

## 4. Sequence Ringkas (Controller -> Service -> Odoo)

1. Controller dipanggil oleh route.
1. Controller memanggil `OdooService::getProducts()`.
1. `getProducts()` memanggil `authenticate()`.
1. `authenticate()` memanggil `jsonRpcCall()` dengan `common.login`.
1. UID disimpan pada property object service.
1. `getProducts()` memanggil `jsonRpcCall()` dengan `object.execute_kw` (`search_read`).
1. Data hasil Odoo dinormalisasi oleh `normalizeProduct()`.
1. Data kembali ke controller.
1. Controller:
   - kirim ke view/API, atau
   - teruskan ke `ProductSyncService::sync()` untuk penyimpanan lokal.

---

## 5. Catatan

- Method `getProductsFromPgsql()` di `OdooService` sudah ditandai deprecated dan hanya meneruskan ke `getProducts()`.
- Implementasi saat ini sudah memakai Odoo API sebagai sumber utama data.
