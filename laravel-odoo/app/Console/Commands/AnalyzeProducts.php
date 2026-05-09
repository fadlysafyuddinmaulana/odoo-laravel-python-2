<?php

namespace App\Console\Commands;

use App\Models\AnalysisRun;
use App\Services\OdooService;
use App\Services\PythonService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analyze:products {--limit=500 : Number of products to analyze}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run product stock analysis via Python service';

    /**
     * Execute the console command.
     */
    public function handle(OdooService $odoo, PythonService $python): int
    {
        $runAt = now();

        try {
            $limit = (int) $this->option('limit');
            $products = $this->normalizeProductsForAnalysis($odoo->getProducts($limit > 0 ? $limit : 500));
            $result = $python->analyze($products);

            if (!is_array($result) || ($result['status'] ?? null) !== 'success') {
                $message = is_array($result) ? (string) ($result['message'] ?? 'Unknown Python analyze error') : 'Invalid Python analyze response';
                $this->storeRun([
                    'source' => 'scheduler',
                    'status' => 'failed',
                    'total_products' => 0,
                    'ok_stock' => 0,
                    'low_stock' => 0,
                    'empty_stock' => 0,
                    'message' => $message,
                    'ran_at' => $runAt,
                ]);
                $this->error('Analyze failed: ' . $message);
                Log::warning('analyze:products failed', ['message' => $message]);

                return self::FAILURE;
            }

            $rows = $result['data'] ?? [];
            if (!is_array($rows)) {
                $rows = [];
            }

            $total = count($rows);
            $lowStock = 0;
            $okStock = 0;
            $emptyStock = 0;
            $productsData = [];
            $seenNames = [];

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $productName = (string) ($row['name'] ?? '');
                
                // Skip duplicate product names (keep first occurrence only)
                if (!empty($productName) && in_array($productName, $seenNames, true)) {
                    continue;
                }
                
                if (!empty($productName)) {
                    $seenNames[] = $productName;
                }

                $stock = (int) ($row['stock'] ?? $row['qty_available'] ?? 0);
                $status = strtoupper((string) ($row['status'] ?? ''));

                if ($stock <= 0) {
                    $emptyStock++;
                } elseif ($status === 'LOW STOCK') {
                    $lowStock++;
                } else {
                    $okStock++;
                }

                // Simpan detail produk, satu entry per unique product name
                $productsData[] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'name' => $productName,
                    'stock' => $stock,
                    'price' => (float) ($row['price'] ?? $row['list_price'] ?? 0),
                    'status' => $status === 'LOW STOCK' ? 'low' : ($stock <= 0 ? 'empty' : 'ok'),
                ];
            }

            $this->storeRun([
                'source' => 'scheduler',
                'status' => 'success',
                'total_products' => count($seenNames),
                'ok_stock' => $okStock,
                'low_stock' => $lowStock,
                'empty_stock' => $emptyStock,
                'message' => null,
                'ran_at' => $runAt,
                'products_data' => $productsData,
            ]);

            Log::info('analyze:products completed', [
                'total' => count($seenNames),
                'low_stock' => $lowStock,
                'ok_stock' => $okStock,
                'empty_stock' => $emptyStock,
            ]);

            $this->info("Analyze completed. Total: " . count($seenNames) . " (unique names), Low stock: {$lowStock}, Empty: {$emptyStock}, OK: {$okStock}");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->storeRun([
                'source' => 'scheduler',
                'status' => 'failed',
                'total_products' => 0,
                'ok_stock' => 0,
                'low_stock' => 0,
                'empty_stock' => 0,
                'message' => $exception->getMessage(),
                'ran_at' => $runAt,
            ]);
            Log::error('analyze:products exception', ['message' => $exception->getMessage()]);
            $this->error('Analyze failed: ' . $exception->getMessage());

            return self::FAILURE;
        }
    }

    private function storeRun(array $payload): void
    {
        try {
            AnalysisRun::create($payload);
        } catch (Throwable $exception) {
            Log::warning('Failed to persist analysis run', ['message' => $exception->getMessage()]);
        }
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
}
