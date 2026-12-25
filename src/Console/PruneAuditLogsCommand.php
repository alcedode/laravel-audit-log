<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Console;

use Alcedo\AuditLog\Services\AuditRetentionService;
use Illuminate\Console\Command;

final class PruneAuditLogsCommand extends Command
{
    protected $signature = 'audit-log:prune
        {--days= : Override configured retention period in days}
        {--tenant= : Limit pruning to a specific tenant ID}
        {--dry-run : Count matching rows without deleting them}';

    protected $description = 'Prune audit log entries older than the configured retention period.';

    public function handle(AuditRetentionService $retentionService): int
    {
        $daysOption = $this->option('days');
        $days = is_string($daysOption) && $daysOption !== '' ? (int) $daysOption : null;

        $tenantOption = $this->option('tenant');
        $tenantId = is_string($tenantOption) && $tenantOption !== '' ? $tenantOption : null;

        $dryRun = (bool) $this->option('dry-run');

        $count = $retentionService->prune($days, $tenantId, $dryRun);

        if ($dryRun) {
            $this->info("Dry run: {$count} audit log record(s) would be pruned.");
        } else {
            $this->info("Pruned {$count} audit log record(s).");
        }

        return self::SUCCESS;
    }
}
