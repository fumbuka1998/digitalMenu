<?php

namespace App\Console\Commands;

use App\Support\Subscriptions\SubscriptionLifecycleService;
use Illuminate\Console\Command;

class EnforceSubscriptionLifecycle extends Command
{
    protected $signature = 'subscriptions:enforce-lifecycle {--dry-run : Report what would change without saving (not implemented; reserved)}';

    protected $description = 'Apply due scheduled changes and enforce subscription lifecycle transitions.';

    public function handle(SubscriptionLifecycleService $service): int
    {
        $result = $service->enforce();

        $this->info("Scanned: {$result['scanned']}");
        $this->info("Transitioned: {$result['transitioned']}");

        foreach ($result['transitions'] as $label => $count) {
            $this->line(" - {$label}: {$count}");
        }

        $this->info("Scheduled changes applied: {$result['changes_applied']}");
        $this->info("Scheduled changes failed: {$result['changes_failed']}");

        return self::SUCCESS;
    }
}
