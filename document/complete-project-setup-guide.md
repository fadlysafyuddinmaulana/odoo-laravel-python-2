# Step-by-Step Project Setup Guide

Panduan lengkap membuat project Odoo-Laravel-Python dari awal sampai siap production, termasuk setup API yang belum ada di Laravel versi sekarang.

---

## Quick Start — Buat project dari awal

Jika ingin membuat project ini dari awal (baru), gunakan salah satu alur berikut: 1) Buat project Laravel baru dan Python service, atau 2) Clone repository contoh dan jalankan dependensi. Di bawah ada perintah praktis untuk Windows, Linux/macOS.

### A. Buat project baru (Windows)

1. Buat folder kerja dan buat Laravel project:

```powershell
mkdir odoo-laravel-python
cd odoo-laravel-python
composer create-project laravel/laravel laravel-odoo
cd laravel-odoo
```

2. Install dependency PHP & JS, lalu buat key:

```powershell
composer install
npm install
npm run dev
copy .env.example .env
php artisan key:generate
```

3. Edit `.env` sesuai database dan Odoo (lihat bagian 2 di panduan).

4. Buat Python service:

```powershell
cd ..
mkdir python-service
cd python-service
python -m venv venv
venv\Scripts\activate
python -m pip install --upgrade pip
pip install Flask requests python-dotenv
# Buat file app.py dan folder services, lalu isi sesuai panduan (lihat bagian 6)
```

### B. Buat project baru (Linux / macOS)

```bash
mkdir odoo-laravel-python
cd odoo-laravel-python
composer create-project laravel/laravel laravel-odoo
cd laravel-odoo
composer install
npm install
npm run dev
cp .env.example .env
php artisan key:generate

cd ..
mkdir python-service
cd python-service
python3 -m venv venv
source venv/bin/activate
python -m pip install --upgrade pip
pip install -r requirements.txt || pip install Flask requests python-dotenv
```

### C. Jika ingin langsung clone repository (jika tersedia)

Ganti `<repo-url>` dengan URL repository Anda:

```bash
git clone <repo-url> odoo-laravel-python
cd odoo-laravel-python/laravel-odoo
composer install
cp .env.example .env      # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run dev

cd ../python-service
python -m venv venv
source venv/bin/activate  # Windows: venv\Scripts\activate
pip install -r requirements.txt
python app.py
```

Catatan singkat:

- Pastikan MySQL berjalan dan kredensial di `.env` valid.
- Pastikan URL Odoo di `.env` benar (ODOO_URL, ODOO_DATABASE, ODOO_USERNAME, ODOO_API_KEY).
- Untuk Windows gunakan `copy` dan `venv\Scripts\activate`.

Untuk detail konfigurasi file dan kode (controller, services, migration, dan Flask app), lihat sisa panduan di dokumen ini.

## 0. System Requirements

Sebelum memulai, pastikan sudah install di sistem:

### Windows

- **PHP 8.2+** - [windows.php.net](https://windows.php.net/)
- **Composer** - [getcomposer.org](https://getcomposer.org/)
- **Node.js 18+** - [nodejs.org](https://nodejs.org/)
- **MySQL 8.0+** - [dev.mysql.com](https://dev.mysql.com/downloads/mysql/)
- **Python 3.10+** - [python.org](https://www.python.org/)
- **Git** - [git-scm.com](https://git-scm.com/)
- **Text Editor/IDE** - VS Code, PhpStorm, atau sejenisnya

### Linux (Ubuntu/Debian)

```bash
# Update package manager
sudo apt update && sudo apt upgrade -y

# Install PHP dan extensions
sudo apt install php8.2 php8.2-{curl,dom,xml,mbstring,pdo,mysql,zip} php8.2-cli -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js
sudo apt install nodejs npm -y

# Install MySQL
sudo apt install mysql-server -y

# Install Python
sudo apt install python3 python3-pip python3-venv -y

# Install Git
sudo apt install git -y
```

### macOS

```bash
# Install Homebrew (jika belum)
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# Install tools
brew install php@8.2 composer node mysql python@3.10 git

# Link PHP
brew link php@8.2
```

---

## 1. Create New Laravel Project

### 1.1 Create Project via Composer

```bash
# Buat folder project
mkdir odoo-laravel-python
cd odoo-laravel-python

# Buat Laravel project baru
composer create-project laravel/laravel laravel-odoo

# Atau menggunakan Laravel installer
laravel new laravel-odoo --with=mysql

# Masuk folder
cd laravel-odoo
```

### 1.2 Project Structure After Creation

```txt
laravel-odoo/
├── app/
│   ├── Console/
│   ├── Http/
│   │   └── Controllers/
│   ├── Models/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── vendor/
├── .env
├── .env.example
├── composer.json
├── package.json
└── artisan
```

---

## 2. Database Setup

### 2.1 Create Database

```bash
# Masuk MySQL CLI
mysql -u root -p

# Di dalam MySQL CLI
CREATE DATABASE laravel_odoo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'laravel_user'@'localhost' IDENTIFIED BY 'laravel_password';
GRANT ALL PRIVILEGES ON laravel_odoo.* TO 'laravel_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2.2 Update .env File

Edit `laravel-odoo/.env`:

```env
APP_NAME=OdooLaravelPython
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=debug

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_odoo
DB_USERNAME=laravel_user
DB_PASSWORD=laravel_password

# Odoo Configuration
ODOO_URL=http://127.0.0.1:8069
ODOO_DATABASE=odoo_inventory_demo
ODOO_USERNAME=openpg
ODOO_API_KEY=openpgpwd

# Python Service
PYTHON_SERVICE_URL=http://localhost:5000
PYTHON_SERVICE_TIMEOUT=60

# Cache & Session
CACHE_DRIVER=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

### 2.3 Generate App Key

```bash
php artisan key:generate
```

---

## 3. Install Dependencies

### 3.1 Composer Dependencies (PHP)

```bash
# Sudah terinstall dari laravel/laravel template, tapi pastikan update:
composer install

# Update dependencies (optional)
composer update
```

Dependency penting yang sudah include:

- `laravel/framework` - Framework utama
- `laravel/sanctum` - API authentication (jika perlu)
- `laravel/tinker` - Interactive shell

### 3.2 NPM Dependencies (JavaScript)

```bash
# Install npm packages
npm install

# Build assets untuk development
npm run dev

# Atau build untuk production
npm run build
```

### 3.3 Python Dependencies

```bash
# Keluar dari folder laravel-odoo, masuk parent folder
cd ..

# Buat folder python-service
mkdir python-service
cd python-service

# Buat virtual environment
python -m venv venv

# Activate venv
# Windows:
venv\Scripts\activate
# Linux/Mac:
source venv/bin/activate

# Buat requirements.txt
cat > requirements.txt << EOF
Flask==3.1.3
requests==2.33.1
python-dotenv==1.0.0
EOF

# Install dependencies
pip install -r requirements.txt
```

---

## 4. Create Project Structure & Files

### 4.1 Create Directories

```bash
# Di folder laravel-odoo

# Create app structure
mkdir -p app/Services
mkdir -p app/Http/Controllers/Api
mkdir -p database/migrations
mkdir -p resources/views/products
mkdir -p storage/logs
mkdir -p config
```

### 4.2 Create Config File - `laravel-odoo/config/odoo.php`

```bash
# Via Artisan
php artisan make:config odoo
```

Atau buat manual: `laravel-odoo/config/odoo.php`

```php
<?php

return [
    'url' => env('ODOO_URL', 'http://localhost:8069'),
    'db' => env('ODOO_DATABASE', env('ODOO_DB', 'odoo_inventory_demo')),
    'username' => env('ODOO_USERNAME', 'openpg'),
    'password' => env('ODOO_API_KEY', env('ODOO_PASSWORD', 'openpgpwd')),
];
```

### 4.3 Create Services

#### File: `laravel-odoo/app/Services/OdooService.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OdooService
{
    protected $url;
    protected $db;
    protected $username;
    protected $password;
    protected $uid;

    public function __construct()
    {
        $this->url = config('odoo.url');
        $this->db = config('odoo.db');
        $this->username = config('odoo.username');
        $this->password = config('odoo.password');
    }

    public function authenticate()
    {
        $payload = $this->jsonRpcCall([
            'service' => 'common',
            'method' => 'login',
            'args' => [$this->db, $this->username, $this->password],
        ]);

        $uid = data_get($payload, 'result');

        if (!is_int($uid) || $uid <= 0) {
            throw new RuntimeException('Odoo authentication failed.');
        }

        $this->uid = $uid;
        return $this->uid;
    }

    public function getProducts(int $limit = 500)
    {
        $this->authenticate();

        $payload = $this->jsonRpcCall([
            'service' => 'object',
            'method' => 'execute_kw',
            'args' => [
                $this->db,
                $this->uid,
                $this->password,
                'product.product',
                'search_read',
                [[]],
            ],
            'kwargs' => [
                'fields' => [
                    'id', 'name', 'list_price', 'qty_available',
                    'image_1920', 'barcode', 'default_code',
                    'categ_id', 'type'
                ],
                'limit' => $limit,
                'order' => 'name asc',
            ],
        ]);

        $products = data_get($payload, 'result');

        if (!is_array($products)) {
            throw new RuntimeException('Unexpected Odoo response.');
        }

        return array_map(function ($product) {
            return $this->normalizeProduct($product);
        }, $products);
    }

    protected function normalizeProduct(array $product): array
    {
        return [
            'id' => (int) ($product['id'] ?? 0),
            'name' => (string) ($product['name'] ?? ''),
            'list_price' => (float) ($product['list_price'] ?? 0),
            'qty_available' => (float) ($product['qty_available'] ?? 0),
            'image_1920' => $product['image_1920'] ?? null,
            'barcode' => $product['barcode'] ?? null,
            'default_code' => $product['default_code'] ?? null,
            'categ_id' => is_array($product['categ_id'] ?? null) ? $product['categ_id'][1] ?? null : null,
            'type' => $product['type'] ?? 'product',
        ];
    }

    protected function jsonRpcCall(array $params)
    {
        $response = Http::asJson()->post($this->url . '/jsonrpc', [
            'jsonrpc' => '2.0',
            'method' => 'call',
            'params' => $params,
            'id' => 1,
        ]);

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new RuntimeException('Odoo returned invalid response.');
        }

        if (array_key_exists('error', $payload)) {
            $message = data_get($payload, 'error.data.message')
                ?? data_get($payload, 'error.message')
                ?? 'Unexpected Odoo error.';
            throw new RuntimeException($message);
        }

        return $payload;
    }
}
```

#### File: `laravel-odoo/app/Services/PythonService.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PythonService
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.python.url', 'http://localhost:5000');
    }

    public function analyze($products)
    {
        $response = Http::timeout(60)->post(
            $this->baseUrl . '/analyze',
            $products
        );

        return $response->json();
    }

    public function health()
    {
        try {
            $response = Http::timeout(5)->get($this->baseUrl . '/health');
            return $response->json();
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
```

#### File: `laravel-odoo/app/Services/ProductSyncService.php`

```php
<?php

namespace App\Services;

use App\Models\Product;

class ProductSyncService
{
    public function sync($products)
    {
        foreach ($products as $item) {
            Product::updateOrCreate(
                ['odoo_id' => $item['id']],
                [
                    'name' => $item['name'],
                    'price' => $item['list_price'],
                    'stock' => $item['qty_available'],
                    'image' => $item['image_1920'] ?? null,
                ]
            );
        }
    }
}
```

### 4.4 Create Model - `laravel-odoo/app/Models/Product.php`

```bash
php artisan make:model Product -m
```

Edit model:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'odoo_id',
        'name',
        'price',
        'stock',
        'image',
    ];
}
```

Edit migration: `laravel-odoo/database/migrations/[timestamp]_create_products_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('odoo_id')->unique();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->longText('image')->nullable();
            $table->timestamps();

            $table->index('odoo_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
```

Run migration:

```bash
php artisan migrate
```

---

## 5. Create API Routes & Controllers (IMPORTANT - Ini yang belum ada!)

### 5.1 Update `laravel-odoo/routes/api.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductApiController;

// API Resources
Route::apiResource('products', ProductApiController::class);

// Additional API endpoints
Route::post('/products/sync', [ProductApiController::class, 'syncFromOdoo']);
Route::post('/products/analyze', [ProductApiController::class, 'analyze']);
Route::get('/health', [ProductApiController::class, 'health']);
```

### 5.2 Create API Controller - `laravel-odoo/app/Http/Controllers/Api/ProductApiController.php`

```bash
php artisan make:controller Api/ProductApiController --api
```

Isi controller:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\OdooService;
use App\Services\PythonService;
use App\Services\ProductSyncService;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    /**
     * GET /api/products
     * List semua produk dari database lokal
     */
    public function index()
    {
        $products = Product::paginate(50);

        return response()->json([
            'status' => 'success',
            'data' => $products->items(),
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
            ]
        ]);
    }

    /**
     * POST /api/products/sync
     * Sinkronisasi produk dari Odoo ke database lokal
     */
    public function syncFromOdoo(OdooService $odoo, ProductSyncService $sync)
    {
        try {
            $products = $odoo->getProducts(500);
            $sync->sync($products);

            return response()->json([
                'status' => 'success',
                'message' => 'Products synchronized successfully',
                'count' => count($products)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/products/analyze
     * Alur wajib: Laravel ambil data dari Odoo dulu, lalu kirim ke Python service
     */
    public function analyze(OdooService $odoo, PythonService $python)
    {
        try {
            // 1) Ambil produk real-time dari Odoo lewat service Laravel
            $products = $odoo->getProducts(500);

            // 2) Kirim hasil fetch Odoo ke Python untuk dianalisis
            $result = $python->analyze($products);

            return response()->json([
                'status' => 'success',
                'source' => 'odoo_then_python',
                'fetched_from_odoo' => count($products),
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/products/{id}
     * Get single product
     */
    public function show(Product $product)
    {
        return response()->json([
            'status' => 'success',
            'data' => $product
        ]);
    }

    /**
     * POST /api/products
     * Create new product
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'odoo_id' => 'nullable|integer|unique:products',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|string',
        ]);

        $product = Product::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product created',
            'data' => $product
        ], 201);
    }

    /**
     * PUT /api/products/{id}
     * Update product
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'price' => 'numeric|min:0',
            'stock' => 'integer|min:0',
            'image' => 'nullable|string',
        ]);

        $product->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product updated',
            'data' => $product
        ]);
    }

    /**
     * DELETE /api/products/{id}
     * Delete product
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Product deleted'
        ]);
    }

    /**
     * GET /api/health
     * Health check
     */
    public function health()
    {
        return response()->json([
            'status' => 'healthy',
            'timestamp' => now()
        ]);
    }
}
```

### 5.3 Test API Endpoints

```bash
# Start Laravel server
php artisan serve

# Di terminal lain, test endpoints:

# 1. Health check
curl http://localhost:8000/api/health

# 2. Get products
curl http://localhost:8000/api/products

# 3. Sync from Odoo
curl -X POST http://localhost:8000/api/products/sync

# 4. Create product
curl -X POST http://localhost:8000/api/products \
  -H "Content-Type: application/json" \
  -d '{"name":"Test","price":100,"stock":10}'

# 5. Analyze (Laravel fetch dari Odoo dulu, lalu kirim ke Python)
curl -X POST http://localhost:8000/api/products/analyze
```

### 5.4 Urutan Integrasi Wajib: Laravel -> Odoo -> Python

Gunakan urutan ini agar konsisten dengan perubahan terbaru:

1. Laravel memanggil `OdooService::getProducts()` untuk ambil data real-time dari Odoo.
1. Laravel (controller) menerima data mentah Odoo.
1. Laravel memanggil `PythonService::analyze($products)` dan mengirim data Odoo tadi ke Flask.
1. Flask mengembalikan hasil analisis (`status`, `stock_level`, dan data turunan lain).
1. Laravel mengembalikan JSON response ke client atau menampilkannya ke view.

Contoh cepat validasi urutan:

```bash
# A. Pastikan Odoo fetch via Laravel berhasil
php artisan tinker
$odoo = app(App\Services\OdooService::class);
$items = $odoo->getProducts(3);
count($items);

# B. Baru jalankan analyze endpoint
curl -X POST http://localhost:8000/api/products/analyze
```

---

## Kernel & Scheduler (Artisan Kernel & Scheduled Tasks)

Berikut langkah praktis untuk membuat dan menjadwalkan tugas `artisan` (kernel) di project ini.

1. Buat command Artisan

```bash
php artisan make:command SyncProductsFromOdoo
```

2. Implementasi minimal di `app/Console/Commands/SyncProductsFromOdoo.php`:

```php
<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncProductsFromOdoo extends Command
{
    protected $signature = 'products:sync';
    protected $description = 'Sync products from Odoo to local DB';

    public function handle()
    {
        $odoo = app(\App\Services\OdooService::class);
        $sync = app(\App\Services\ProductSyncService::class);

        $products = $odoo->getProducts(500);
        $sync->sync($products);

        $this->info('Products synced: ' . count($products));
    }
}
```

3. Daftarkan ke scheduler di `app/Console/Kernel.php` (metode `schedule`):

```php
use Illuminate\Console\Scheduling\Schedule;

protected function schedule(Schedule $schedule)
{
    // Jalankan setiap jam
    $schedule->command('products:sync')->hourly();
}
```

4. Menjalankan scheduler

- Linux/macOS (cron): tambahkan entry berikut agar `schedule:run` dipanggil setiap menit:

```cron
* * * * * cd /path/to/laravel-odoo && php artisan schedule:run >> /dev/null 2>&1
```

- Windows (Task Scheduler): buat task menjalankan:

```
C:\path\to\php.exe C:\path\to\project\artisan schedule:run
```

- Alternatif (development): jalankan worker long-running:

```bash
php artisan schedule:work
```

5. Production: jalankan di process manager (Supervisor/systemd)

Contoh `systemd` unit:

```ini
[Unit]
Description=Laravel Scheduler

[Service]
User=www-data
WorkingDirectory=/path/to/laravel-odoo
ExecStart=/usr/bin/php artisan schedule:work
Restart=always

[Install]
WantedBy=multi-user.target
```

6. Testing

- Jalankan manual: `php artisan products:sync`.
- Jalankan scheduler sekali: `php artisan schedule:run --verbose`.
- Cek log: `storage/logs/laravel.log`.

---

## 6. Create Python Flask Service

### 6.1 Create `python-service/app.py`

```python
from flask import Flask, jsonify, request
from services.odoo_client import get_products, get_low_stock_products
import traceback
import os
from dotenv import load_dotenv

load_dotenv()

app = Flask(__name__)

@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint"""
    return jsonify({
        'status': 'healthy',
        'service': 'python-service'
    })

@app.route('/products', methods=['GET'])
def products():
    """Get all products from Odoo"""
    try:
        limit = request.args.get('limit', default=500, type=int)
        products_data = get_products(limit)

        return jsonify({
            'status': 'success',
            'data': products_data,
            'count': len(products_data)
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e)
        }), 500

@app.route('/products/low-stock', methods=['GET'])
def low_stock_products():
    """Get products with low stock"""
    try:
        threshold = request.args.get('threshold', default=10, type=int)
        limit = request.args.get('limit', default=500, type=int)
        products_data = get_low_stock_products(threshold, limit)

        return jsonify({
            'status': 'success',
            'data': products_data,
            'count': len(products_data),
            'threshold': threshold
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e)
        }), 500

@app.route('/analyze', methods=['GET', 'POST'])
def analyze():
    """Analyze products"""
    try:
        data = None

        if request.method == 'POST':
            data = request.get_json(silent=True)

        if not data:
            data = get_products(limit=500)

        if not isinstance(data, list):
            data = []

        analyzed = []
        for product in data:
            if isinstance(product, dict):
                stock = product.get('stock') or product.get('qty_available') or 0
                try:
                    stock_int = int(stock) if stock is not None else 0
                except (ValueError, TypeError):
                    stock_int = 0

                product['status'] = 'LOW STOCK' if stock_int < 10 else 'OK'
                product['stock_level'] = stock_int
                analyzed.append(product)

        return jsonify({
            'status': 'success',
            'data': analyzed,
            'count': len(analyzed)
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e),
            'traceback': traceback.format_exc()
        }), 500

if __name__ == '__main__':
    port = os.getenv('FLASK_PORT', 5000)
    app.run(host='0.0.0.0', port=int(port), debug=True)
```

### 6.2 Create `python-service/services/odoo_client.py`

```python
import requests
import os
from typing import List, Dict, Optional
from dotenv import load_dotenv

load_dotenv()

class OdooClient:
    def __init__(self, url: str = None, db: str = None, username: str = None, password: str = None):
        self.url = url or os.getenv('ODOO_URL', 'http://localhost:8069')
        self.db = db or os.getenv('ODOO_DATABASE', 'odoo_inventory_demo')
        self.username = username or os.getenv('ODOO_USERNAME', 'openpg')
        self.password = password or os.getenv('ODOO_API_KEY', 'openpgpwd')
        self.uid = None
        self._session = requests.Session()

    def _jsonrpc_call(self, service: str, method: str, args: list = None, kwargs: dict = None) -> dict:
        if args is None:
            args = []
        if kwargs is None:
            kwargs = {}

        payload = {
            'jsonrpc': '2.0',
            'method': 'call',
            'params': {
                'service': service,
                'method': method,
                'args': args,
                'kwargs': kwargs,
            },
            'id': 1,
        }

        try:
            response = self._session.post(f'{self.url}/jsonrpc', json=payload, timeout=30)
            response.raise_for_status()
            result = response.json()

            if 'error' in result:
                raise Exception(f"Odoo Error: {result['error'].get('message', 'Unknown error')}")

            return result.get('result', {})
        except Exception as e:
            raise Exception(f"Connection failed: {str(e)}")

    def authenticate(self) -> int:
        try:
            uid = self._jsonrpc_call('common', 'login', [self.db, self.username, self.password])

            if not isinstance(uid, int) or uid <= 0:
                raise Exception('Invalid Odoo credentials')

            self.uid = uid
            return uid
        except Exception as e:
            raise Exception(f"Auth failed: {str(e)}")

    def get_products(self, limit: int = 500) -> List[Dict]:
        if not self.uid:
            self.authenticate()

        products = self._jsonrpc_call(
            'object',
            'execute_kw',
            [self.db, self.uid, self.password, 'product.product', 'search_read', [[]]],
            {'fields': ['id', 'name', 'list_price', 'qty_available', 'image_1920'], 'limit': limit}
        )

        return [self._normalize_product(p) for p in products] if isinstance(products, list) else []

    def _normalize_product(self, product: dict) -> dict:
        return {
            'id': int(product.get('id', 0)),
            'name': str(product.get('name', '')),
            'list_price': float(product.get('list_price', 0)),
            'qty_available': float(product.get('qty_available', 0)),
            'image_1920': product.get('image_1920'),
        }

def get_products(limit: int = 500) -> List[Dict]:
    try:
        client = OdooClient()
        return client.get_products(limit)
    except Exception as e:
        print(f"Error: {str(e)}")
        return []

def get_low_stock_products(threshold: int = 10, limit: int = 500) -> List[Dict]:
    try:
        client = OdooClient()
        products = client.get_products(limit)
        return [p for p in products if p['qty_available'] < threshold]
    except Exception as e:
        print(f"Error: {str(e)}")
        return []
```

---

## 7. Run Everything

### 7.1 Terminal 1: Laravel Server

```bash
cd laravel-odoo
php artisan serve
# Output: Laravel development server started on http://127.0.0.1:8000
```

### 7.2 Terminal 2: Python Flask Service

```bash
cd python-service
source venv/bin/activate  # Windows: venv\Scripts\activate
python app.py
# Output: Running on http://127.0.0.1:5000/
```

### 7.3 Terminal 3: Frontend Watch (Optional)

```bash
cd laravel-odoo
npm run dev
```

---

## 8. Testing All Components

### 8.1 Test 1: Laravel API Health

```bash
curl http://localhost:8000/api/health

# Expected:
# {"status":"healthy","timestamp":"2026-05-07T..."}
```

### 8.2 Test 2: Python Flask Health

```bash
curl http://localhost:5000/health

# Expected:
# {"status":"healthy","service":"python-service"}
```

### 8.3 Test 3: Odoo Connection via Tinker

```bash
cd laravel-odoo
php artisan tinker

# Di dalam Tinker:
$odoo = app(App\Services\OdooService::class);
$uid = $odoo->authenticate();
echo $uid;  # Should return integer > 0
```

### 8.4 Test 4: Get Products from Odoo

```bash
php artisan tinker

$odoo = app(App\Services\OdooService::class);
$products = $odoo->getProducts(5);
dd($products);
```

### 8.5 Test 5: Sync Products to Database

```bash
curl -X POST http://localhost:8000/api/products/sync

# Expected:
# {"status":"success","message":"Products synchronized successfully","count":N}
```

### 8.6 Test 6: Get Products from API

```bash
curl http://localhost:8000/api/products

# Expected:
# {"status":"success","data":[...],"pagination":{...}}
```

### 8.7 Test 7: Analyze Products

```bash
curl -X POST http://localhost:5000/analyze \
  -H "Content-Type: application/json" \
  -d '[]'

# Expected:
# {"status":"success","data":[...],"count":0}
```

---

## 9. Directory Structure After All Setup

```txt
odoo-laravel-python/
├── laravel-odoo/
│   ├── app/
│   │   ├── Console/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── Api/
│   │   │   │       └── ProductApiController.php    ✅ NEW
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   │   └── Product.php                         ✅ NEW
│   │   ├── Services/
│   │   │   ├── OdooService.php                     ✅ NEW
│   │   │   ├── PythonService.php                   ✅ NEW
│   │   │   └── ProductSyncService.php              ✅ NEW
│   │   └── Providers/
│   ├── config/
│   │   ├── odoo.php                                ✅ NEW
│   │   └── services.php
│   ├── database/
│   │   ├── migrations/
│   │   │   └── [timestamp]_create_products_table.php ✅ NEW
│   │   ├── seeders/
│   │   └── factories/
│   ├── resources/
│   │   ├── views/
│   │   └── js/
│   ├── routes/
│   │   ├── api.php                                 ✅ UPDATED
│   │   └── web.php
│   ├── storage/
│   ├── tests/
│   ├── vendor/
│   ├── .env                                        ✅ UPDATED
│   ├── .env.example
│   ├── composer.json
│   ├── package.json
│   └── artisan
│
├── python-service/
│   ├── services/
│   │   └── odoo_client.py                          ✅ NEW
│   ├── app.py                                      ✅ NEW
│   ├── requirements.txt                            ✅ NEW
│   ├── venv/
│   └── .env (optional)
│
└── document/
    ├── odoo-data-retrieval-flow.md
    ├── odoo-setup-guide.md
    └── python-laravel-integration.md
```

---

## 10. Checklist Verifikasi

Sebelum dianggap selesai, pastikan:

- [ ] PHP 8.2+ terinstall
- [ ] Composer terinstall
- [ ] Node.js 18+ terinstall
- [ ] MySQL/MariaDB berjalan
- [ ] Python 3.10+ terinstall
- [ ] Database `laravel_odoo` created
- [ ] `.env` file sudah dikonfigurasi (Odoo credentials)
- [ ] `composer install` berhasil
- [ ] `npm install` berhasil
- [ ] `php artisan migrate` berhasil
- [ ] `php artisan key:generate` berhasil
- [ ] `pip install -r requirements.txt` berhasil di python-service
- [ ] OdooService class created
- [ ] PythonService class created
- [ ] ProductApiController created dengan 7 endpoints
- [ ] API routes di `routes/api.php` ter-setup
- [ ] Flask app.py dan odoo_client.py created di python-service
- [ ] Laravel server bisa start (`php artisan serve`)
- [ ] Python Flask server bisa start (`python app.py`)
- [ ] `curl localhost:8000/api/health` return 200
- [ ] `curl localhost:5000/health` return 200
- [ ] Odoo connection berhasil di Tinker
- [ ] Products bisa di-sync dari Odoo ke DB lokal
- [ ] API endpoint `/api/products` return data

---

## 11. Quick Command Reference

| Task                      | Command                                      | Folder         |
| ------------------------- | -------------------------------------------- | -------------- |
| Start Laravel             | `php artisan serve`                          | laravel-odoo   |
| Start Flask               | `python app.py`                              | python-service |
| Run migrations            | `php artisan migrate`                        | laravel-odoo   |
| Test in Tinker            | `php artisan tinker`                         | laravel-odoo   |
| Install PHP deps          | `composer install`                           | laravel-odoo   |
| Install JS deps           | `npm install`                                | laravel-odoo   |
| Build JS assets           | `npm run dev`                                | laravel-odoo   |
| Install Python deps       | `pip install -r requirements.txt`            | python-service |
| Activate Python venv      | `source venv/bin/activate`                   | python-service |
| Create Laravel controller | `php artisan make:controller ControllerName` | laravel-odoo   |
| Create Laravel model      | `php artisan make:model ModelName -m`        | laravel-odoo   |
| Clear Laravel cache       | `php artisan cache:clear`                    | laravel-odoo   |
| Test API endpoint         | `curl http://localhost:8000/api/products`    | -              |
| Test Flask endpoint       | `curl http://localhost:5000/health`          | -              |

---

## 12. Troubleshooting

### Error: "Class 'App\Services\OdooService' not found"

```bash
# Clear autoloader cache
composer dump-autoload
```

### Error: "Connection refused to localhost:8069"

```bash
# Pastikan Odoo server running
# Cek config di .env:
grep ODOO_URL .env
```

### Error: "Table 'laravel_odoo.products' doesn't exist"

```bash
php artisan migrate --fresh
```

### Error: "ModuleNotFoundError: No module named 'flask'"

```bash
cd python-service
pip install -r requirements.txt
```

### Error: "No such table: products" setelah setup

```bash
php artisan migrate
```

---

## 13. Next Steps

Setelah project berhasil setup:

1. **Customize** - Sesuaikan field produk dengan kebutuhan
2. **Authentication** - Setup API authentication (Sanctum, Passport, JWT)
3. **Frontend** - Buat UI untuk display produk
4. **Testing** - Buat unit tests dan feature tests
5. **Documentation** - Dokumentasi API lengkap
6. **Deployment** - Deploy ke server production

---

## 14. Project Completion Checklist

```text
✅ System requirements verified
✅ Laravel project created
✅ Database setup
✅ Dependencies installed (Composer, NPM, PIP)
✅ Config files created
✅ Services implemented (OdooService, PythonService, ProductSyncService)
✅ Models & Migrations created
✅ API Routes setup
✅ API Controller implemented (7 endpoints)
✅ Python Flask app created
✅ OdooClient Python class created
✅ All services tested
✅ Integration tested
✅ Documentation created
```

Project siap production! 🚀
