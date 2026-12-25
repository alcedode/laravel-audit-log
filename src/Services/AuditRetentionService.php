<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Services;

use Alcedo\AuditLog\Models\AuditLog;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;

final readonly class AuditRetentionService
{
    public function __construct(
        private ConfigRepository $config,
    ) {
    }

    /**
     * Prune audit logs older than the configured (or specified) number of days.
     *
     * Executes directly via the query builder so retention policies can enforce
     * legal data-retention windows while AuditLog Eloquent instances remain immutable.
     */
    public function prune(?int $days = null, ?string $tenantId = null, bool $dryRun = false): int
    {
        $retentionDays = $days ?? (int) $this->config->get('audit-log.retention.days', 365);

        if ($retentionDays < 1) {
            throw new InvalidArgumentException("Retention days must be at least 1; got {$retentionDays}.");
        }

        $cutoff = now()->subDays($retentionDays);
        $query = AuditLog::query()->where('created_at', '<', $cutoff);

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        if ($dryRun) {
            return $query->count();
        }

        return (int) $query->delete();
    }
}
