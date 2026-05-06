<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OdooService;
use Illuminate\Http\Request;
use App\Models\Product;

class ProductApiController extends Controller
{
    private function normalizeProducts(array $products): array
    {
        return array_map(static function (array $product) {
            return [
                'odoo_id' => $product['id'] ?? null,
                'name' => $product['name'] ?? '-',
                'price' => $product['price'] ?? $product['list_price'] ?? 0,
                'stock' => $product['stock'] ?? $product['qty_available'] ?? 0,
                'image' => $product['image'] ?? $product['image_1920'] ?? null,
            ];
        }, $products);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(OdooService $odoo)
    {
        $products = $this->normalizeProducts($odoo->getProducts(500));

        return response()->json([
            'status' => 'success',
            'data' => $products
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'odoo_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id, OdooService $odoo)
    {
        $product = collect($this->normalizeProducts($odoo->getProducts(500)))
            ->firstWhere('odoo_id', (int) $id);

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $product = Product::query()->whereKey($id)->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found',
            ], 404);
        }

        $validated = $request->validate([
            'odoo_id' => ['nullable', 'integer'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'image' => ['nullable', 'string', 'max:255'],
        ]);

        $product->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product updated successfully',
            'data' => $product,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::query()->whereKey($id)->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found',
            ], 404);
        }

        Product::destroy($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Product deleted successfully',
        ]);
    }
}
