<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OdooService;
use App\Services\ProductSyncService;
use App\Models\Product;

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
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(OdooService $odoo)
    {
        $products = $odoo->getProducts();

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['odoo_id' => $p['id']],
                [
                    'name' => $p['name'] ?? null,
                    'price' => $p['list_price'] ?? 0,
                    'stock' => $p['qty_available'] ?? 0,
                    'image' => $p['image_1920'] ?? null,
                ]
            );
        }

        $this->info('Products synced: ' . count($products));
    }
}
