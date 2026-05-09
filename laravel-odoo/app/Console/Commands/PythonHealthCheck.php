<?php

namespace App\Console\Commands;

use App\Services\PythonService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PythonHealthCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'python:health-check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Python service health endpoint';

    /**
     * Execute the console command.
     */
    public function handle(PythonService $python): int
    {
        try {
            $health = $python->health();
            $status = (string) ($health['status'] ?? 'unknown');

            if ($status !== 'healthy') {
                $message = (string) ($health['message'] ?? 'Python service is not healthy');
                Log::warning('python:health-check unhealthy', [
                    'response' => $health,
                ]);
                $this->error('Python service unhealthy: ' . $message);

                return self::FAILURE;
            }

            Log::info('python:health-check healthy', [
                'response' => $health,
            ]);
            $this->info('Python service healthy');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::error('python:health-check exception', [
                'message' => $exception->getMessage(),
            ]);
            $this->error('Python health-check failed: ' . $exception->getMessage());

            return self::FAILURE;
        }
    }
}
