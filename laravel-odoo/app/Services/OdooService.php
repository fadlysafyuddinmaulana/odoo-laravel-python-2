<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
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

        if (! is_int($uid) || $uid <= 0) {
            throw new RuntimeException('Odoo authentication failed. Check ODOO_USERNAME / ODOO_API_KEY (or legacy ODOO_PASSWORD) and whether the account is locked.');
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
                    'id', 
                    'name', 
                    'list_price', 
                    'qty_available',
                    'image_1920',
                    'barcode',
                    'default_code',
                    'categ_id',
                    'type'
                ],
                'limit' => $limit,
                'order' => 'name asc',
            ],
        ]);

        $products = data_get($payload, 'result');

        if (! is_array($products)) {
            throw new RuntimeException('Unexpected Odoo products response.');
        }

        return array_map(function ($product) {
            return $this->normalizeProduct($product);
        }, $products);
    }

    /**
     * Get products directly from Odoo API (preferred method)
     * 
     * @deprecated Use getProducts() instead - this method is kept for backward compatibility
     */
    public function getProductsFromPgsql(int $limit = 50): array
    {
        return $this->getProducts($limit);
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

        if (! is_array($payload)) {
            throw new RuntimeException('Odoo returned an invalid response.');
        }

        if (array_key_exists('error', $payload)) {
            $message = data_get($payload, 'error.data.message')
                ?? data_get($payload, 'error.message')
                ?? 'Unexpected Odoo response.';

            throw new RuntimeException($message);
        }

        return $payload;
    }
}