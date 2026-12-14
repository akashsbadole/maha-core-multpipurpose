<?php

namespace App\Console\Commands;

use App\Models\ErrorIssue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class PruneErrorIssues extends Command
{
    protected $signature = 'errors:prune';

    protected $description = 'Delete resolved or ignored error issues older than the retention window';

    public function handle(): int
    {
        if (! Schema::hasTable('error_issues')) {
            $this->info('error_issues table missing; nothing to prune.');

            return self::SUCCESS;
        }

        $days = (int) config('error_tracker.retention_days', 90);
        $deleted = ErrorIssue::whereIn('status', ['resolved', 'ignored'])
            ->where('last_seen_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Pruned {$deleted} error issue(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
