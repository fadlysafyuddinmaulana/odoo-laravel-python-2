# Odoo Data Integration - Update Documentation

## Perubahan Utama

Sistem telah diperbarui untuk mengambil data **langsung dari Odoo API** daripada query langsung ke PostgreSQL database. Ini memberikan beberapa keuntungan:

✅ **Keuntungan:**

- Data real-time dari Odoo tanpa delay database sync
- Tidak perlu akses PostgreSQL database
- Lebih aman dan terenkapsulasi
- Lebih maintainable dan scalable
- Support untuk lebih banyak field produk

---

## File-file yang Diubah

### 1. Laravel Backend (PHP)

#### `app/Services/OdooService.php`

**Perubahan:**

- `getProducts()` - Ditingkatkan untuk mengambil lebih banyak field:
  - `id`, `name`, `list_price`, `qty_available`
  - `image_1920`, `barcode`, `default_code`
  - `categ_id`, `type`
- `getProductsFromPgsql()` - Sekarang **deprecated** dan memanggil `getProducts()`
- `_normalizeProduct()` - Method baru untuk normalize data dari Odoo
- Dihapus: Logic kompleks database PostgreSQL queries

```php
// Gunakan ini (Odoo API):
$products = $odoo->getProducts(100);

// Bukan ini lagi (PostgreSQL):
$products = $odoo->getProductsFromPgsql(100); // masih bekerja tapi deprecated
```

#### `app/Http/Controllers/ProductController.php`

**Perubahan:**

- `index()` - Sekarang langsung menggunakan Odoo API, tidak perlu fallback kompleks
- `analyze()` - Updated untuk menggunakan `getProducts()`
- `analyzeView()` - Updated untuk menggunakan `getProducts()`
- Dihapus: Complex fallback logic

#### `app/Http/Controllers/Api/ProductApiController.php`

**Perubahan:**

- `index()` - Updated untuk menggunakan `getProducts()`
- `show()` - Updated untuk menggunakan `getProducts()`
- Semua method sekarang fetch dari Odoo API

#### `app/Console/Commands/SyncProducts.php`

**Status:** ✅ Sudah benar, menggunakan `getProducts()`

---

### 2. Python Service

#### `python-service/services/odoo_client.py`

**Perubahan Besar:** Sekarang ini adalah **OdooClient class** yang powerful dengan:

**New Features:**

- `OdooClient` class untuk manage koneksi ke Odoo
- Direct connection ke Odoo JSON-RPC API (tidak melalui Laravel)
- Method-method baru:
  - `get_products()` - Get all products
  - `search_products(domain)` - Search dengan filter
  - `get_product_by_id()` - Get single product
  - `get_low_stock_products()` - Get products with low stock

**Helper Functions:**

```python
get_products(limit=500)  # Main entry point
get_products_by_category(category_id, limit=500)  # Filter by category
get_low_stock_products(threshold=10, limit=500)  # Get low stock items
```

**Environment Variables yang Digunakan:**

```
ODOO_URL - URL Odoo instance (default: http://localhost:8069)
ODOO_DB - Database name (default: odoo_inventory_demo)
ODOO_USERNAME - Username (default: openpg)
ODOO_API_KEY atau ODOO_PASSWORD - API key/password
```

#### `python-service/app.py`

**Perubahan:** Flask app diperluas dengan new endpoints

**Endpoints:**

```
GET /health
  - Health check

GET /products?limit=500
  - Get all products
  - Returns: {status, data, count}

GET /products/low-stock?threshold=10&limit=500
  - Get products with low stock
  - Returns: {status, data, count, threshold}

GET|POST /analyze
  - Analyze products (accept JSON or fetch from Odoo)
  - Returns: {status, data, count} dengan stock analysis
```

#### `python-service/requirements.txt`

**Perubahan:**

- Added: `python-dotenv==1.0.0` untuk load environment variables

#### `python-service/.env.example`

**Baru:** Template file untuk environment configuration

---

## Cara Menggunakan

### Setup Laravel

1. Pastikan environment variables sudah benar di `.env`:

```env
ODOO_URL=http://your-odoo-instance:8069
ODOO_DATABASE=your_odoo_db
ODOO_USERNAME=your_username
ODOO_API_KEY=your_api_key_or_password
```

2. Test connection:

```bash
php artisan tinker
$odoo = app(App\Services\OdooService::class);
$products = $odoo->getProducts(10);  // Should return 10 products
```

### Setup Python Service

1. Copy `.env.example` ke `.env`:

```bash
cd python-service
cp .env.example .env
```

2. Update `.env` dengan Odoo credentials yang benar

3. Install dependencies:

```bash
pip install -r requirements.txt
```

4. Run service:

```bash
python app.py
```

5. Test endpoints:

```bash
# Get products
curl http://localhost:5000/products?limit=100

# Get low stock
curl http://localhost:5000/products/low-stock?threshold=20

# Analyze products
curl -X POST http://localhost:5000/analyze

# Health check
curl http://localhost:5000/health
```

---

## Flow Data

### Previous Flow (PostgreSQL):

```
Laravel → Odoo PostgreSQL ← Odoo
(slow, need direct DB access)
```

### New Flow (Odoo API):

```
Laravel → Odoo JSON-RPC API ← Odoo
(fast, real-time, secure)

Python Service → Odoo JSON-RPC API ← Odoo
(direct connection, no Laravel dependency)
```

---

## API Responses

### Get Products

```json
{
  "id": 1,
  "name": "Product Name",
  "list_price": 99.99,
  "qty_available": 10,
  "image_1920": "base64_encoded_image",
  "barcode": "123456789",
  "default_code": "PROD-001",
  "categ_id": "Electronics",
  "type": "product"
}
```

### Analyze Products

```json
{
  "id": 1,
  "name": "Product Name",
  "list_price": 99.99,
  "qty_available": 10,
  "stock": 10,
  "status": "OK", // "OK" or "LOW STOCK"
  "stock_level": 10
}
```

---

## Troubleshooting

### Error: "Odoo authentication failed"

- Check ODOO_USERNAME dan ODOO_PASSWORD di environment
- Verifikasi akses di Odoo

### Error: "Failed to connect to Odoo"

- Check ODOO_URL
- Pastikan Odoo server running
- Test connection: `curl http://odoo-url:8069/web`

### Slow Response

- Check network connection ke Odoo
- Verifikasi Odoo server performance
- Reduce `limit` parameter

### Image tidak load

- Check konfigurasi image di Odoo
- Verify field `image_1920` ada di Odoo

---

## Migration Checklist

- [x] OdooService.php - Updated
- [x] ProductController.php - Updated
- [x] ProductApiController.php - Updated
- [x] Python odoo_client.py - Rewritten
- [x] Python app.py - Updated
- [x] requirements.txt - Updated
- [x] Documentation - Created

---

## Next Steps (Optional Improvements)

1. **Caching**: Implement Redis caching untuk products yang jarang berubah
2. **Webhooks**: Setup Odoo webhooks untuk real-time product updates
3. **Error Handling**: Add retry logic dengan exponential backoff
4. **Monitoring**: Add logging dan monitoring untuk production
5. **Testing**: Write unit tests untuk Odoo service
6. **Documentation**: Add API documentation (OpenAPI/Swagger)

---

## Support

Jika ada masalah atau pertanyaan:

1. Check error messages dan logs
2. Verify Odoo credentials
3. Test manual connection ke Odoo API
4. Check network connectivity
