<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PythonService
{
    protected string $baseUrl;

    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.python.url', 'http://localhost:5000'), '/');
        $this->timeout = max((int) config('services.python.timeout', 30), 1);
    }

    public function analyze(array $products): array
    {
        $response = Http::acceptJson()
            ->timeout($this->timeout)
            ->post($this->baseUrl . '/analyze', $products);

        $response->throw();

        $payload = $response->json();

        return is_array($payload)
            ? $payload
            : [
                'status' => 'error',
                'message' => 'Invalid Python service response',
                'data' => [],
            ];
    }

    public function health(): array
    {
        $response = Http::acceptJson()
            ->timeout($this->timeout)
            ->get($this->baseUrl . '/health');

        $response->throw();

        $payload = $response->json();

        return is_array($payload)
            ? $payload
            : [
                'status' => 'error',
                'message' => 'Invalid Python service response',
            ];
    }
}