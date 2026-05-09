<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunScheduledTasksOnce extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scheduler:test-all {--limit=500 : Product analyze limit}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run sync, analyze, and python health-check once for quick scheduler simulation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $limit = $limit > 0 ? $limit : 500;

        $this->info('Running scheduled task simulation...');

        $results = [];

        $results[] = [
            'command' => 'sync:products',
            'exit_code' => $this->call('sync:products'),
        ];

        $results[] = [
            'command' => 'analyze:products --limit=' . $limit,
            'exit_code' => $this->call('analyze:products', ['--limit' => $limit]),
        ];

        $results[] = [
            'command' => 'python:health-check',
            'exit_code' => $this->call('python:health-check'),
        ];

        $this->newLine();
        $this->info('Simulation summary:');

        $hasFailure = false;

        foreach ($results as $result) {
            $ok = ((int) $result['exit_code']) === self::SUCCESS;
            if (!$ok) {
                $hasFailure = true;
            }

            $label = $ok ? 'SUCCESS' : 'FAILED';
            $this->line(sprintf('- %s => %s (exit code %d)', $result['command'], $label, (int) $result['exit_code']));
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
