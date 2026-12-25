<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Services;

use Alcedo\AuditLog\Exceptions\TenantIsolationException;
use Alcedo\AuditLog\Models\AuditLog;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tenant-aware query repository for inspecting audit history safely.
 */
final readonly class AuditLogRepository
{
    public function __construct(
        private ConfigRepository $config,
    ) {
    }

    /**
     * Build a tenant-isolated query over audit logs.
     *
     * @return Builder<AuditLog>
     */
    public function query(
        ?string $tenantId = null,
        ?string $entityType = null,
        string|int|null $entityId = null,
        ?string $event = null,
        ?string $actorId = null,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
    ): Builder {
        $requireTenant = (bool) $this->config->get('audit-log.tenancy.require_tenant_scope', false);

        if ($requireTenant && ($tenantId === null || trim($tenantId) === '')) {
            throw new TenantIsolationException('A non-empty tenant ID is required when strict tenant isolation is enabled.');
        }

        $query = AuditLog::query()->orderByDesc('id');

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        if ($entityType !== null) {
            $query->where('entity_type', $entityType);
        }

        if ($entityId !== null) {
            $query->where('entity_id', (string) $entityId);
        }

        if ($event !== null) {
            $query->where('event', $event);
        }

        if ($actorId !== null) {
            $query->where('actor_id', $actorId);
        }

        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('created_at', '<=', $to);
        }

        return $query;
    }

    /**
     * @return Collection<int, AuditLog>
     */
    public function forEntity(
        string $entityType,
        string|int $entityId,
        ?string $tenantId = null,
        int $limit = 100,
    ): Collection {
        return $this->query(
            tenantId: $tenantId,
            entityType: $entityType,
            entityId: $entityId,
        )->limit($limit)->get();
    }
}
