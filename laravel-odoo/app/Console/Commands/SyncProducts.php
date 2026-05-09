<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OdooService;
use App\Services\ProductSyncService;
use App\Models\AnalysisRun;
use Throwable;

class SyncProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:products';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize products from Odoo into local database';

    /**
     * Execute the console command.
     */
    public function handle(OdooService $odoo, ProductSyncService $sync): int
    {
        $runAt = now();

        try {
            $products = $odoo->getProducts();
            $sync->sync($products);

            // Store sync details untuk historis dengan deduplicate by product name
            $seenNames = [];
            $productsData = [];
            
            foreach ($products as $product) {
                $productName = (string) ($product['name'] ?? '');
                
                // Skip duplicate product names (keep first occurrence only)
                if (!empty($productName) && in_array($productName, $seenNames, true)) {
                    continue;
                }
                
                if (!empty($productName)) {
                    $seenNames[] = $productName;
                }
                
                $productsData[] = [
                    'id' => (int) ($product['id'] ?? 0),
                    'name' => $productName,
                    'stock' => (int) ($product['qty_available'] ?? 0),
                    'price' => (float) ($product['list_price'] ?? 0),
                ];
            }

            AnalysisRun::create([
                'source' => 'sync',
                'status' => 'success',
                'total_products' => count($seenNames),
                'ok_stock' => 0,
                'low_stock' => 0,
                'empty_stock' => 0,
                'message' => null,
                'ran_at' => $runAt,
                'products_data' => $productsData,
            ]);

            $this->info('Products synced: ' . count($seenNames) . ' (unique product names)');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            AnalysisRun::create([
                'source' => 'sync',
                'status' => 'failed',
                'total_products' => 0,
                'ok_stock' => 0,
                'low_stock' => 0,
                'empty_stock' => 0,
                'message' => $exception->getMessage(),
                'ran_at' => $runAt,
                'products_data' => null,
            ]);

            $this->error('Sync failed: ' . $exception->getMessage());

            return self::FAILURE;
        }
    }
}
