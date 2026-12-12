<?php

use Illuminate\Support\Facades\Schedule;

// Needs a cron entry:  * * * * * php /path/to/artisan schedule:run
Schedule::command('reminders:send-due')->dailyAt('10:00')->timezone('Asia/Kolkata');
