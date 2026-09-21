<?php

namespace Universal\VisitorAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Universal\VisitorAnalytics\Models\PageVisit;
use Universal\VisitorAnalytics\Models\VisitorSession;

class PruneVisitorAnalytics extends Command
{
    protected $signature = 'visitor-analytics:prune {--days= : Override configured retention days}';

    protected $description = 'Remove old visitor analytics records.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('visitor-analytics.retention_days', 180));
        $cutoff = now()->subDays($days);

        PageVisit::query()->where('visited_at', '<', $cutoff)->delete();
        VisitorSession::query()->where('last_seen_at', '<', $cutoff)->doesntHave('pageVisits')->delete();

        $this->info("Visitor analytics records older than {$days} days were pruned.");

        return self::SUCCESS;
    }
}
