<?php

use Illuminate\Support\Facades\Schedule;

// Needs a cron entry:  * * * * * php /path/to/artisan schedule:run
Schedule::command('reminders:send-due')->dailyAt('10:00')->timezone('Asia/Kolkata');
Schedule::command('invoices:generate-recurring')->dailyAt('09:00')->timezone('Asia/Kolkata');
Schedule::command('errors:prune')->dailyAt('03:00')->timezone('Asia/Kolkata');
