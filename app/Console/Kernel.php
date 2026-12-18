<?php

namespace App\Console;

use App\Jobs\RunScheduledAccountBatchUpdates;
use App\Models\AccountBatchUpdate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();

        /**
         * 
         * Make scheduled updates to the user's account on the date they specified
         * 
         */
        $schedule->job(new RunScheduledAccountBatchUpdates)->hourly(); // Updates are date-based, so hourly catches each user's midnight.
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
