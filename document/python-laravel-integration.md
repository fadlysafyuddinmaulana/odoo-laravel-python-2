# Python-Laravel Integration Guide

Panduan lengkap untuk mengintegrasikan Python service ke Laravel, termasuk setup Flask, komunikasi HTTP, dan orchestration.

---

## 1. Arsitektur Integrasi

```text
┌─────────────────────────────────────────────────────────┐
│                    USER/CLIENT                          │
└──────────────────────┬──────────────────────────────────┘
                       │ Browser/HTTP Request
                       ▼
┌─────────────────────────────────────────────────────────┐
│                 LARAVEL (PHP)                           │
│                                                         │
│  Route /products → ProductController → PythonService    │
│         ↓ Call HTTP POST                                │
│         ▼                                               │
│  PythonService::analyze($products) → curl POST          │
└─────────────┬───────────────────────────────────────────┘
              │ HTTP POST http://localhost:5000/analyze
              │ Content-Type: application/json
              ▼
┌─────────────────────────────────────────────────────────┐
│              PYTHON FLASK (Python)                      │
│                                                         │
│  @app.route('/analyze', methods=['POST'])               │
│  ↓                                                      │
│  Analyze product data (stock level, status)             │
│  ↓                                                      │
│  Return JSON response                                   │
└─────────────┬───────────────────────────────────────────┘
              │ HTTP Response JSON
              ▼
┌─────────────────────────────────────────────────────────┐
│              LARAVEL (PHP) - Response                   │
│  Return view('products.analyze', ['data' => ...])       │
└─────────────────────────────────────────────────────────┘
```

---

## 2. Python Service Architecture

### 2.1 Folder Structure

```txt
python-service/
├── app.py                      # Flask app utama
├── requirements.txt            # Dependencies Python
├── .env                        # Environment variables (optional)
└── services/
    └── odoo_client.py         # OdooClient class
```

### 2.2 File: `python-service/app.py`

Ini adalah Flask server yang menyediakan API endpoints:

| Endpoint              | Method | Input                     | Output                  | Fungsi                 |
| --------------------- | ------ | ------------------------- | ----------------------- | ---------------------- |
| `/health`             | GET    | -                         | `{"status": "healthy"}` | Health check           |
| `/products`           | GET    | `?limit=500`              | List produk             | Ambil produk dari Odoo |
| `/products/low-stock` | GET    | `?threshold=10&limit=500` | List produk             | Filter stok rendah     |
| `/analyze`            | POST   | JSON array produk         | Analyzed produk         | Analisis status stok   |

**Contoh Flask app struktur:**

```python
from flask import Flask, request, jsonify
from services.odoo_client import get_products

app = Flask(__name__)

@app.route('/health', methods=['GET'])
def health():
    return jsonify({'status': 'healthy'})

@app.route('/analyze', methods=['POST'])
def analyze():
    data = request.get_json()  # Ambil JSON dari Laravel
    # Process data...
    return jsonify({'status': 'success', 'data': analyzed})

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
```

### 2.3 File: `python-service/requirements.txt`

```txt
Flask==3.1.3
requests==2.33.1
python-dotenv==1.0.0
```

---

## 3. Setup Python Service

### 3.1 Instalasi Step-by-Step

```bash
# 1. Masuk folder python-service
cd python-service

# 2. Buat virtual environment (recommended)
python -m venv venv

# 3. Activate virtual environment
# Windows:
venv\Scripts\activate
# Linux/Mac:
source venv/bin/activate

# 4. Install dependencies
pip install -r requirements.txt

# 5. Test Flask server
python app.py
# Output: Running on http://127.0.0.1:5000/
```

### 3.2 Environment Variables (Optional)

Buat file `.env` di folder `python-service/`:

```bash
# Flask Configuration
FLASK_ENV=development
FLASK_DEBUG=true
FLASK_HOST=0.0.0.0
FLASK_PORT=5000

# Odoo Configuration (auto-read dari .env)
ODOO_URL=http://127.0.0.1:8069
ODOO_DATABASE=odoo_inventory_demo
ODOO_USERNAME=openpg
ODOO_API_KEY=openpgpwd
```

Akses di Python:

```python
import os
from dotenv import load_dotenv

load_dotenv()

FLASK_PORT = os.getenv('FLASK_PORT', 5000)
ODOO_URL = os.getenv('ODOO_URL')
```

---

## 4. Setup Laravel untuk Call Python Service

### 4.1 File: `laravel-odoo/app/Services/PythonService.php`

Service ini bertanggung jawab mengkomunikasikan Laravel dengan Flask:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PythonService
{
    // URL Flask server (pastikan sesuai dengan config)
    protected $baseUrl = 'http://localhost:5000';

    /**
     * Call Flask /analyze endpoint
     * @param array $products - Data produk yang ingin dianalisis
     * @return array - Hasil analisis dari Flask
     */
    public function analyze($products)
    {
        $response = Http::post(
            $this->baseUrl . '/analyze',
            $products  // Dikirim sebagai JSON body
        );

        return $response->json();
    }

    /**
     * Call Flask /health endpoint
     */
    public function health()
    {
        try {
            $response = Http::get($this->baseUrl . '/health');
            return $response->json();
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Call Flask /products endpoint
     */
    public function getProducts($limit = 500)
    {
        try {
            $response = Http::get(
                $this->baseUrl . '/products',
                ['limit' => $limit]
            );
            return $response->json();
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
```

**Dependency Injection di Controller:**

```php
class ProductController extends Controller
{
    public function analyze(PythonService $python)
    {
        // Laravel otomatis inject instance PythonService
        $result = $python->analyze([...]);
        return $result;
    }
}
```

### 4.2 Konfigurasi (Optional) - File: `laravel-odoo/config/services.php`

Untuk centralisasi konfigurasi, edit `config/services.php`:

```php
'python' => [
    'url' => env('PYTHON_SERVICE_URL', 'http://localhost:5000'),
    'timeout' => env('PYTHON_SERVICE_TIMEOUT', 30),
],
```

Gunakan di service:

```php
class PythonService
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.python.url');
    }
}
```

---

## 5. Controller Integration

### 5.1 File: `laravel-odoo/app/Http/Controllers/ProductController.php`

Method `analyze()` dan `analyzeView()` menggunakan PythonService:

```php
class ProductController extends Controller
{
    // ... method lain ...

    /**
     * Analyze produk via Python service (API endpoint)
     * GET /analyze-products
     */
    public function analyze(PythonService $python)
    {
        // Ambil produk dari Odoo
        $products = $this->normalizeProductsForAnalysis(
            app(OdooService::class)->getProducts(500)
        );

        // Kirim ke Python untuk dianalisis
        $result = $python->analyze($products);

        // Return response JSON
        return response()->json($result);
    }

    /**
     * Analyze produk dan tampilkan di view (web)
     * GET /analyze-products-view
     */
    public function analyzeView(PythonService $python, OdooService $odoo)
    {
        $error = null;

        try {
            // 1. Ambil produk dari Odoo
            $sourceProducts = $this->normalizeProductsForAnalysis(
                $odoo->getProducts(500)
            );

            // 2. Kirim ke Python untuk dianalisis
            $pythonResult = $python->analyze($sourceProducts);

            // 3. Proses response
            $products = $this->normalizeAnalyzedProducts(
                is_array($pythonResult) ? $pythonResult : []
            );
        } catch (Throwable $exception) {
            $products = [];
            $error = $exception->getMessage();
        }

        // 4. Calculate statistics
        $stats = $this->calculateAnalyzeStats($products);

        // 5. Return view dengan data
        return view('products.analyze', [
            'products' => $products,
            'stats' => $stats,
            'error' => $error,
        ]);
    }

    // Helper methods...
    private function normalizeProductsForAnalysis(array $products): array
    {
        // Map field dari Odoo ke format untuk Python
    }

    private function normalizeAnalyzedProducts(array $payload): array
    {
        // Process response dari Python
    }

    private function calculateAnalyzeStats(array $rows): array
    {
        // Hitung statistik
    }
}
```

### 5.2 Routes Integration

File: `laravel-odoo/routes/web.php`

```php
use App\Http\Controllers\ProductController;

// API endpoint - return JSON
Route::get('/analyze-products', [ProductController::class, 'analyze']);

// View endpoint - return HTML
Route::get('/analyze-products-view', [ProductController::class, 'analyzeView']);
```

---

## 6. Data Flow & Communication Protocol

### 6.1 Request dari Laravel ke Flask

#### HTTP POST to Flask /analyze

```http
POST http://localhost:5000/analyze HTTP/1.1
Host: localhost:5000
Content-Type: application/json

[
  {
    "id": 1,
    "name": "Product A",
    "price": 100,
    "stock": 5
  },
  {
    "id": 2,
    "name": "Product B",
    "price": 200,
    "stock": 50
  }
]
```

**Laravel code:**

```php
$response = Http::post(
    'http://localhost:5000/analyze',
    $products  // Array produk
);

$result = $response->json();
// Result:
// [
//   {"id": 1, "name": "Product A", "status": "LOW STOCK", ...},
//   {"id": 2, "name": "Product B", "status": "OK", ...}
// ]
```

### 6.2 Response dari Flask

#### HTTP 200 Response

```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "name": "Product A",
      "price": 100,
      "stock": 5,
      "status": "LOW STOCK",
      "stock_level": 5
    }
  ],
  "count": 1
}
```

#### HTTP 500 Error

```json
{
  "status": "error",
  "message": "Database connection failed",
  "data": [],
  "traceback": "..."
}
```

---

## 7. Testing Integration

### 7.1 Test Flask Server Berjalan

```bash
# Cek health endpoint
curl http://localhost:5000/health

# Response:
# {"status": "healthy"}
```

### 7.2 Test Flask Analyze Endpoint

```bash
# POST sample data
curl -X POST http://localhost:5000/analyze \
  -H "Content-Type: application/json" \
  -d '[
    {"id": 1, "name": "Test Product", "price": 100, "stock": 5},
    {"id": 2, "name": "Test Product 2", "price": 200, "stock": 50}
  ]'
```

### 7.3 Test dari Laravel (Tinker)

```bash
php artisan tinker

# Test PythonService
$python = app(App\Services\PythonService::class);

# Test health
$health = $python->health();
dd($health);

# Test analyze
$data = [
  ['id' => 1, 'name' => 'Product A', 'stock' => 5],
  ['id' => 2, 'name' => 'Product B', 'stock' => 50]
];
$result = $python->analyze($data);
dd($result);
```

### 7.4 Test via Browser

```text
http://localhost:8000/analyze-products
http://localhost:8000/analyze-products-view
```

---

## 8. Running Both Services (Development)

### 8.1 Terminal 1: Laravel Dev Server

```bash
cd laravel-odoo
php artisan serve
# Output: Server running on http://127.0.0.1:8000
```

### 8.2 Terminal 2: Python Flask Server

```bash
cd python-service
source venv/bin/activate  # Windows: venv\Scripts\activate
python app.py
# Output: Running on http://127.0.0.1:5000/
```

### 8.3 Terminal 3: Frontend Watch (Optional)

```bash
cd laravel-odoo
npm run dev
```

### 8.4 Combined: Concurrently (Optional)

Edit `laravel-odoo/package.json`:

```json
{
  "scripts": {
    "dev-all": "concurrently \"php artisan serve\" \"cd ../python-service && python app.py\" \"npm run dev\""
  }
}
```

Run:

```bash
npm run dev-all
```

---

## 9. Error Handling & Retry Logic

### 9.1 Handle Flask Down (503/Connection Error)

```php
class PythonService
{
    public function analyze($products, $retries = 3)
    {
        $attempts = 0;
        $lastError = null;

        while ($attempts < $retries) {
            try {
                $response = Http::timeout(30)
                    ->post($this->baseUrl . '/analyze', $products);

                if ($response->successful()) {
                    return $response->json();
                }

                $lastError = $response->body();
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                $attempts++;
                sleep(1);  // Tunggu 1 detik sebelum retry
                continue;
            }
        }

        throw new \Exception("Python service error after {$retries} retries: {$lastError}");
    }
}
```

### 9.2 Timeout Configuration

```php
$response = Http::timeout(30)  // 30 detik timeout
    ->post($this->baseUrl . '/analyze', $products);
```

---

## 10. Troubleshooting

### 10.1 Error: "Connection refused" ke Flask

**Masalah:** Flask server tidak berjalan atau port salah.

**Solusi:**

```bash
# Cek apakah Flask jalan
curl http://localhost:5000/health

# Jika tidak, start Flask:
cd python-service
source venv/bin/activate
python app.py

# Pastikan port 5000 terbuka
netstat -an | grep 5000  # Linux/Mac
netstat -ano | findstr :5000  # Windows
```

### 10.2 Error: "Module not found" di Python

**Masalah:** Dependencies Python tidak terinstall.

**Solusi:**

```bash
cd python-service
pip install -r requirements.txt

# Atau install package yang specific:
pip install Flask==3.1.3
```

### 10.3 Error: "Invalid JSON response"

**Masalah:** Response dari Flask tidak valid JSON.

**Solusi:**

```php
// Di PythonService, debug response:
$response = Http::post($this->baseUrl . '/analyze', $products);

// Log raw response
\Log::debug('Flask response:', [
    'status' => $response->status(),
    'body' => $response->body(),
    'headers' => $response->headers(),
]);

// Return dengan fallback
if ($response->successful()) {
    return $response->json();
} else {
    return ['status' => 'error', 'message' => $response->body()];
}
```

### 10.4 Error: "Timeout" saat call Flask

**Masalah:** Flask memproses data terlalu lama.

**Solusi:**

```php
// Increase timeout
$response = Http::timeout(60)  // 60 detik
    ->post($this->baseUrl . '/analyze', $products);

// Atau queue untuk async processing
```

---

## 11. Production Deployment

### 11.1 Flask Server

**Gunakan Production WSGI Server (bukan Flask dev server):**

```bash
# Install Gunicorn
pip install gunicorn

# Run dengan Gunicorn
gunicorn -w 4 -b 0.0.0.0:5000 app:app

# Atau dengan systemd service untuk auto-start
```

**File: `/etc/systemd/system/python-service.service`**

```ini
[Unit]
Description=Python Flask Service
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/path/to/python-service
Environment="PATH=/path/to/python-service/venv/bin"
ExecStart=/path/to/python-service/venv/bin/gunicorn -w 4 -b 127.0.0.1:5000 app:app
Restart=always

[Install]
WantedBy=multi-user.target
```

### 11.2 Laravel Configuration

```php
// config/services.php
'python' => [
    'url' => env('PYTHON_SERVICE_URL', 'http://127.0.0.1:5000'),
    'timeout' => env('PYTHON_SERVICE_TIMEOUT', 60),
],
```

`.env` production:

```env
PYTHON_SERVICE_URL=http://127.0.0.1:5000
PYTHON_SERVICE_TIMEOUT=60
```

### 11.3 Reverse Proxy (Nginx)

Jika Flask di server berbeda:

```nginx
location /api/analyze {
    proxy_pass http://python-service:5000/analyze;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}
```

---

## 12. Architecture Comparison

### Synchronous (Current Setup)

```text
Laravel → POST request → Flask (blocking)
         ← JSON response ← Flask
```

**Pros:** Simple, synchronous, debugging mudah
**Cons:** Blocking call, lambat kalau Flask overload

### Asynchronous (Queue-based, future)

```text
Laravel → Queue job
         ↓
      Background worker → Flask
         ↓
      Store result to cache/DB
         ↓
      Frontend poll/WebSocket ← Result
```

**Pros:** Non-blocking, scalable
**Cons:** Complex, needs Redis/database

---

## 13. Quick Reference

| Task                 | Command                                                          | File                                          |
| -------------------- | ---------------------------------------------------------------- | --------------------------------------------- |
| Start Flask          | `python app.py`                                                  | `python-service/app.py`                       |
| Install Python deps  | `pip install -r requirements.txt`                                | `python-service/requirements.txt`             |
| Test Flask           | `curl localhost:5000/health`                                     | -                                             |
| Test integration     | `php artisan tinker` → `app(PythonService::class)->analyze(...)` | -                                             |
| Call analyze         | `http://localhost:8000/analyze-products`                         | -                                             |
| View analyze results | `http://localhost:8000/analyze-products-view`                    | -                                             |
| Debug PythonService  | Edit `app/Services/PythonService.php`                            | `laravel-odoo/app/Services/PythonService.php` |
| Check Flask logs     | Terminal Flask window                                            | -                                             |
| Check Laravel logs   | `tail -f storage/logs/laravel.log`                               | -                                             |
