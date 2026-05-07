# Setup Guide - Mengakses Data dari Odoo

Panduan lengkap untuk mengatur project agar bisa mengambil data dari Odoo via JSON-RPC API.

---

## 1. Prerequisites / Persyaratan

Sebelum memulai, pastikan sudah tersedia:

| Komponen      | Versi        | Fungsi                                            |
| ------------- | ------------ | ------------------------------------------------- |
| PHP           | ^8.2         | Runtime Laravel backend                           |
| Composer      | Latest       | Package manager PHP                               |
| Node.js       | ^18          | Runtime npm (frontend assets)                     |
| npm           | Latest       | Package manager JavaScript                        |
| MySQL/MariaDB | 5.7+         | Database lokal untuk cache produk                 |
| Python        | ^3.8         | Runtime Python service (opsional, untuk analysis) |
| pip           | Latest       | Package manager Python                            |
| Odoo          | 16+ atau 17+ | Instance Odoo yang accessible via HTTP            |

---

## 2. Environment Variables Setup

Edit file `.env` di folder `laravel-odoo/`:

### 2.1 Konfigurasi Koneksi Odoo

```env
# ============================================
# ODOO CONNECTION CONFIGURATION
# ============================================
ODOO_URL=http://127.0.0.1:8069
ODOO_DATABASE=odoo_inventory_demo
ODOO_USERNAME=openpg
ODOO_API_KEY=openpgpwd
```

**Penjelasan:**

- `ODOO_URL`: URL lengkap Odoo server (dengan port jika custom)
- `ODOO_DATABASE`: Nama database Odoo yang ingin diakses
- `ODOO_USERNAME`: Username user Odoo (harus punya akses API)
- `ODOO_API_KEY`: Password atau API key user (jangan gunakan password biasa jika ada 2FA)

### 2.2 Konfigurasi Database Lokal

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_odoo
DB_USERNAME=root
DB_PASSWORD=
```

**Penjelasan:**

- Database lokal berguna untuk menyimpan cache produk Odoo
- Saat runtime, aplikasi bisa ambil dari local DB atau refresh dari Odoo API sesuai kebutuhan

### 2.3 Konfigurasi Laravel Dasar

```env
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_KEY=
LOG_LEVEL=debug
```

---

## 3. Instalasi Dependencies

### 3.1 Backend Laravel (PHP)

```bash
# Masuk ke folder Laravel
cd laravel-odoo

# Install PHP dependencies
composer install

# Copy .env.example jika belum ada .env
cp .env.example .env

# Generate app key
php artisan key:generate

# Setup database dan migration
php artisan migrate --force

# (Optional) Jalankan seeder jika ada
php artisan db:seed
```

### 3.2 Frontend Assets (Node.js)

```bash
# Di folder laravel-odoo

# Install JavaScript dependencies
npm install

# Build assets (development)
npm run dev

# atau build untuk production
npm run build
```

### 3.3 Python Service (Optional - untuk Analisis)

```bash
# Masuk ke folder Python service
cd python-service

# Buat virtual environment (recommended)
python -m venv venv

# Activate venv
# Windows
venv\Scripts\activate
# Linux/Mac
source venv/bin/activate

# Install Python dependencies
pip install -r requirements.txt
```

---

## 4. Struktur Configuration

### 4.1 File: `laravel-odoo/config/odoo.php`

File ini membaca environment variables dan menyediakannya untuk service:

```php
return [
    'url' => env('ODOO_URL', 'http://localhost:8069'),
    'db' => env('ODOO_DATABASE', env('ODOO_DB', 'odoo_inventory_demo')),
    'username' => env('ODOO_USERNAME', 'openpg'),
    'password' => env('ODOO_API_KEY', env('ODOO_PASSWORD', 'openpgpwd')),
];
```

Akses di service:

```php
$url = config('odoo.url');       // Ambil ODOO_URL
$db = config('odoo.db');         // Ambil ODOO_DATABASE
$username = config('odoo.username');
$password = config('odoo.password');
```

---

## 5. Testing Koneksi Odoo

### 5.1 Via Laravel Tinker (Command Line)

```bash
# Masuk ke folder laravel-odoo
cd laravel-odoo

# Buka Tinker (interactive shell)
php artisan tinker

# Di dalam Tinker:
$odoo = app(App\Services\OdooService::class);

# Test authentication
$uid = $odoo->authenticate();
echo "UID: $uid";  // Seharusnya return integer > 0

# Test ambil produk
$products = $odoo->getProducts(5);  // Ambil 5 produk
dd($products);  // Dump data

# Jika berhasil, akan muncul array produk
# Jika error, cek console untuk error message
```

### 5.2 Via API Endpoint

```bash
# Start Laravel dev server (jika belum running)
php artisan serve
# Server akan run di http://localhost:8000

# Di terminal lain, test API:
curl http://localhost:8000/api/products

# Seharusnya return JSON dengan status 200 dan data produk
{
  "status": "success",
  "data": [
    {
      "odoo_id": 1,
      "name": "Product Name",
      "price": 100.00,
      "stock": 50,
      "image": "..."
    }
  ]
}
```

### 5.3 Via Python Service

```bash
# Masuk folder python-service
cd python-service

# Activate venv
source venv/bin/activate  # atau venv\Scripts\activate di Windows

# Test import
python -c "from services.odoo_client import OdooClient; print('Import OK')"

# Test authenticate
python -c "
from services.odoo_client import OdooClient
client = OdooClient()
uid = client.authenticate()
print(f'UID: {uid}')
"

# Test ambil produk
python -c "
from services.odoo_client import get_products
products = get_products(5)
print(f'Total: {len(products)} produk')
for p in products:
    print(f'  - {p[\"name\"]}: {p[\"list_price\"]}')
"
```

---

## 6. Mapping Field Odoo ke Local Database

Saat sinkronisasi produk dari Odoo ke database lokal, field dimapping sebagai berikut:

| Field Odoo      | Field Local | Tipe      | Keterangan                      |
| --------------- | ----------- | --------- | ------------------------------- |
| `id`            | `odoo_id`   | integer   | Primary key dari Odoo           |
| `name`          | `name`      | string    | Nama produk                     |
| `list_price`    | `price`     | decimal   | Harga jual (list price)         |
| `qty_available` | `stock`     | integer   | Stok tersedia                   |
| `image_1920`    | `image`     | text/blob | Image produk (base64)           |
| `default_code`  | -           | string    | SKU/barcode internal (optional) |
| `barcode`       | -           | string    | Barcode produk (optional)       |
| `categ_id`      | -           | integer   | Category ID (optional)          |
| `type`          | -           | string    | Product type (product/service)  |

**Note:** Field yang tidak ada di database lokal hanya disimpan dalam cache memory saat runtime.

---

## 7. Workflow Pengambilan Data

```mermaid
flowchart LR
    A["1. Konfigurasi<br/>.env"] --> B["2. Install<br/>Dependencies"]
    B --> C["3. Create<br/>Database"]
    C --> D["4. Test<br/>Connection"]
    D --> E{Berhasil?}
    E -->|Ya| F["5. Use API<br/>untuk ambil data"]
    E -->|Tidak| G["6. Troubleshoot<br/>di Bagian 8"]
    G --> D
```

---

## 8. Troubleshooting

### 8.1 Error: "Connection refused" atau "Failed to connect to Odoo"

**Masalah:** Service tidak bisa terhubung ke Odoo server.

**Solusi:**

```bash
# Cek apakah Odoo server berjalan
ping 127.0.0.1:8069

# Cek di .env, pastikan ODOO_URL benar
grep ODOO_URL .env

# Cek apakah port 8069 terbuka (atau sesuai Odoo server)
netstat -an | grep 8069  # Linux/Mac
netstat -ano | findstr :8069  # Windows
```

### 8.2 Error: "Odoo authentication failed. Check ODOO_USERNAME / ODOO_API_KEY"

**Masalah:** Username atau password salah.

**Solusi:**

```bash
# Login ke Odoo web interface manual dengan username/password tersebut
# Pastikan user tidak di-lock dan punya akses ke product.product model

# Di Odoo, buat API key:
# 1. Ke Settings > Users > User account
# 2. Copy API key (atau buat baru)
# 3. Update ODOO_API_KEY di .env dengan API key yang benar

# Atau gunakan password, tapi lebih aman pakai API key
ODOO_API_KEY=kode_api_key_dari_odoo
```

### 8.3 Error: "Unexpected Odoo products response"

**Masalah:** Response dari Odoo tidak dalam format yang diharapkan.

**Solusi:**

```bash
# Cek apakah model product.product ada di Odoo
# Login ke Odoo web > Menu > Inventory > Products
# Pastikan ada data produk

# Di Tinker, debug response:
php artisan tinker
$odoo = app(App\Services\OdooService::class);
$response = $odoo->jsonRpcCall([...]);  # Lihat raw response
dd($response);
```

### 8.4 Error: "No such table: products" saat sync

**Masalah:** Tabel produk belum dibuat di database lokal.

**Solusi:**

```bash
# Jalankan migration
php artisan migrate --force

# Atau jika ingin reset semua
php artisan migrate:fresh --force
php artisan db:seed
```

### 8.5 Error: "Call to undefined method OdooService"

**Masalah:** Service tidak ter-load atau ada typo nama method.

**Solusi:**

```bash
# Clear cache
php artisan config:clear
php artisan cache:clear

# Pastikan nama class dan method benar
# OdooService::class
# $odoo->getProducts()  # bukan getProduct (tanpa s)
# $odoo->authenticate() # bukan auth()

# Check file exist
ls app/Services/OdooService.php
```

---

## 9. Development Workflow

### 9.1 Menjalankan Project Lokal

```bash
# Terminal 1: Laravel dev server
cd laravel-odoo
php artisan serve

# Terminal 2: Frontend watch (optional)
cd laravel-odoo
npm run dev

# Terminal 3: Python service (optional, jika perlu analisis)
cd python-service
source venv/bin/activate
python app.py
```

### 9.2 Testing Perubahan

Setiap kali ada perubahan di OdooService atau config:

```bash
# Test di Tinker
php artisan tinker
$products = app(App\Services\OdooService::class)->getProducts(1);
dd($products);

# Atau test via curl
curl http://localhost:8000/api/products

# Atau lihat di browser
http://localhost:8000/products
```

### 9.3 Debugging

```bash
# Cek log real-time (Laravel 11+)
php artisan pail

# Atau buka file log
tail -f storage/logs/laravel.log

# Cek database records
php artisan tinker
DB::table('products')->get();
```

---

## 10. Production Considerations

1. **Jangan hardcode password Odoo** - Selalu gunakan environment variables
2. **Gunakan API Key, bukan password** - Lebih aman dan bisa di-revoke
3. **Setup caching** - Cache hasil fetch Odoo untuk performa lebih baik
4. **Queue/background job** - Sinkronisasi produk dijalan di background, bukan saat request
5. **Rate limiting** - Limit request ke Odoo API agar tidak overload
6. **Error monitoring** - Setup monitoring (Sentry, Rollbar) untuk track error di production
7. **SSL/HTTPS** - Pastikan Odoo server memakai HTTPS

---

## 11. Quick Reference Tabel

| Task                           | Command                            | File                |
| ------------------------------ | ---------------------------------- | ------------------- |
| Setup pertama kali             | `composer install && npm install`  | `laravel-odoo/`     |
| Test koneksi                   | `php artisan tinker`               | -                   |
| Lihat data produk              | `curl localhost:8000/api/products` | -                   |
| Sinkronisasi produk ke DB      | `POST /api/products/sync`          | -                   |
| Edit konfigurasi Odoo          | Edit `.env`                        | `laravel-odoo/.env` |
| View konfigurasi yang ter-load | `php artisan config:show odoo`     | -                   |
| Clear cache                    | `php artisan cache:clear`          | -                   |
