<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Laravel\Lumen\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        Commands\ClearCache::class,
        Commands\SyncGenres::class,
        Commands\SyncPopular::class,
    ];

    protected function schedule(Schedule $schedule)
    {
    }
}
