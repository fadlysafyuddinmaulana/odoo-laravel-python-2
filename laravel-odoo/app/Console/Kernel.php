<?php
namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        $schedulerLog = storage_path('logs/scheduler.log');

        $schedule->command('sync:products')
            ->everyTenMinutes()
            ->withoutOverlapping()
            ->appendOutputTo($schedulerLog);

        $schedule->command('analyze:products --limit=500')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo($schedulerLog);

        $schedule->command('python:health-check')
            ->everyFiveMinutes()
            ->appendOutputTo($schedulerLog);
    }

    /**
     * Register the commands for the application.
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}