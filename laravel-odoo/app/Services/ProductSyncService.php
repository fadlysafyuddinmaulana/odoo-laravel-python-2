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