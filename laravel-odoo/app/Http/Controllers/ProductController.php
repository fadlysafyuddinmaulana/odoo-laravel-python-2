<?php

namespace App\Http\Controllers;

use App\Services\PythonService;
use App\Services\ProductSyncService;
use App\Services\OdooService;
use Throwable;

class ProductController extends Controller
{
    private function mapPythonStatusToLabel(array $product): string
    {
        $rawStatus = strtoupper((string) ($product['status_python'] ?? $product['status'] ?? ''));
        $stock = (int) ($product['stock'] ?? $product['qty_available'] ?? 0);

        if ($stock <= 0) {
            return 'Habis';
        }

        if (in_array($rawStatus, ['LOW STOCK', 'LOW', 'STOK RENDAH'], true) || $stock <= 10) {
            return 'Stok Rendah';
        }

        return 'Stok Aman';
    }

    private function normalizeAnalyzedProducts(array $payload): array
    {
        $rows = $payload['data'] ?? $payload;

        if (!is_array($rows)) {
            $rows = [];
        }

        if (!array_is_list($rows)) {
            $rows = [];
        }

        return array_map(function (array $product) {
            $stock = (int) ($product['stock'] ?? $product['qty_available'] ?? 0);
            $price = (float) ($product['price'] ?? $product['list_price'] ?? 0);

            return [
                'id' => $product['id'] ?? null,
                'name' => $product['name'] ?? '-',
                'price' => $price,
                'stock' => $stock,
                'status_python' => $this->mapPythonStatusToLabel($product),
            ];
        }, $rows);
    }

    private function calculateAnalyzeStats(array $rows): array
    {
        $stats = [
            'total_products' => count($rows),
            'ok_stock' => 0,
            'low_stock' => 0,
            'empty_stock' => 0,
        ];

        foreach ($rows as $row) {
            if (($row['stock'] ?? 0) <= 0) {
                $stats['empty_stock']++;
                continue;
            }

            if (($row['status_python'] ?? '') === 'Stok Rendah') {
                $stats['low_stock']++;
                continue;
            }

            $stats['ok_stock']++;
        }

        return $stats;
    }

    private function normalizeProductsForAnalysis(array $products): array
    {
        return array_map(static function (array $product) {
            return [
                'id' => $product['id'] ?? null,
                'name' => $product['name'] ?? '-',
                'price' => $product['price'] ?? $product['list_price'] ?? 0,
                'stock' => $product['stock'] ?? $product['qty_available'] ?? 0,
                'image' => $product['image'] ?? $product['image_1920'] ?? null,
                'list_price' => $product['list_price'] ?? $product['price'] ?? 0,
                'qty_available' => $product['qty_available'] ?? $product['stock'] ?? 0,
                'image_1920' => $product['image_1920'] ?? $product['image'] ?? null,
            ];
        }, $products);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(OdooService $odoo)
    {
        $error = null;
        $dataSource = 'odoo_api';

        try {
            $products = $odoo->getProducts(100);
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
            $dataSource = 'error';
            $products = [];
        }

        foreach ($products as &$product) {
            if (!empty($product['image_1920'])) {
                $rawImage = $product['image_1920'];
                $isBase64 = is_string($rawImage) && base64_encode(base64_decode($rawImage, true)) === $rawImage;
                $imageBase64 = $isBase64 ? $rawImage : base64_encode((string) $rawImage);
                $product['image_url'] = 'data:image/png;base64,' . $imageBase64;
            } else {
                $product['image_url'] = null;
            }
        }

        return view('products.index', compact('products', 'error', 'dataSource'));
    }

    public function sync(OdooService $odoo, ProductSyncService $sync)
    {
        try {
            $products = $odoo->getProducts();
            $sync->sync($products);

            return redirect('/products')->with('success', 'Products synchronized successfully!');
        } catch (Throwable $exception) {
            return redirect('/products')->with('error', $exception->getMessage());
        }
    }

    public function analyze(PythonService $python)
    {
        $products = $this->normalizeProductsForAnalysis(app(OdooService::class)->getProducts(500));

        $result = $python->analyze($products);

        return response()->json($result);
    }

    public function analyzeView(PythonService $python, OdooService $odoo)
    {
        $error = null;

        try {
            $sourceProducts = $this->normalizeProductsForAnalysis($odoo->getProducts(500));
            $pythonResult = $python->analyze($sourceProducts);
            $products = $this->normalizeAnalyzedProducts(is_array($pythonResult) ? $pythonResult : []);
        } catch (Throwable $exception) {
            $products = [];
            $error = $exception->getMessage();
        }

        $stats = $this->calculateAnalyzeStats($products);

        return view('products.analyze', [
            'products' => $products,
            'stats' => $stats,
            'error' => $error,
        ]);
    }
}
