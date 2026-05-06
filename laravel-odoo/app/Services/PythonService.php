<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PythonService
{
    public function analyze($products)
    {
        $response = Http::post('http://localhost:5000/analyze', $products);

        return $response->json();
    }
}