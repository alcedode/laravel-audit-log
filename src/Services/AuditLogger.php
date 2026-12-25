<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Services;

use Alcedo\AuditLog\Contracts\ActorResolverInterface;
use Alcedo\AuditLog\Contracts\TenantResolverInterface;
use Alcedo\AuditLog\Jobs\RecordAuditLogJob;
use Alcedo\AuditLog\Models\AuditLog;
use Alcedo\AuditLog\Resolvers\RequestContextResolver;
use Alcedo\AuditLog\Support\SensitiveDataSanitizer;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AuditLogger
{
    /** @var array<string, mixed> */
    private array $sharedContext = [];

    public function __construct(
        private readonly ActorResolverInterface $actorResolver,
        private readonly TenantResolverInterface $tenantResolver,
        private readonly RequestContextResolver $requestContextResolver,
        private readonly SensitiveDataSanitizer $sanitizer,
        private readonly ConfigRepository $config,
        private readonly ?Request $request = null,
    ) {
    }

    /**
     * Attach extra key-value context to subsequent audit records in this lifecycle.
     *
     * @param  array<string, mixed>  $context
     */
    public function withContext(array $context): self
    {
        $this->sharedContext = [...$this->sharedContext, ...$context];

        return $this;
    }

    public function clearContext(): void
    {
        $this->sharedContext = [];
    }

    /**
     * Record a model lifecycle event (created, updated, deleted, restored).
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @param  array<string, mixed>  $context
     * @param  list<string>  $modelExcludes
     */
    public function recordModelEvent(
        Model $model,
        string $event,
        array $oldValues = [],
        array $newValues = [],
        array $context = [],
        array $modelExcludes = [],
    ): ?AuditLog {
        if (! (bool) $this->config->get('audit-log.enabled', true)) {
            return null;
        }

        $filteredOld = $this->sanitizer->filterAttributes($oldValues, $modelExcludes);
        $filteredNew = $this->sanitizer->filterAttributes($newValues, $modelExcludes);

        // Skip empty update events where only excluded/sensitive fields changed
        if ($event === 'updated' && $filteredOld === [] && $filteredNew === []) {
            return null;
        }

        $tenantId = $this->resolveTenantIdForModel($model);
        $entityKey = $model->getKey();

        return $this->record(
            event: $event,
            entityType: $model::class,
            entityId: is_scalar($entityKey) ? (string) $entityKey : '',
            oldValues: $filteredOld,
            newValues: $filteredNew,
            context: $context,
            tenantId: $tenantId,
            extraExcludes: $modelExcludes,
        );
    }

    /**
     * Record a custom or model audit event directly.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @param  array<string, mixed>  $context
     * @param  list<string>  $extraExcludes
     */
    public function record(
        string $event,
        string $entityType,
        string|int $entityId,
        array $oldValues = [],
        array $newValues = [],
        array $context = [],
        ?string $tenantId = null,
        array $extraExcludes = [],
    ): ?AuditLog {
        if (! (bool) $this->config->get('audit-log.enabled', true)) {
            return null;
        }

        $actor = $this->actorResolver->resolve();
        $requestMeta = $this->requestContextResolver->resolve($this->request);
        $resolvedTenant = $tenantId ?? $this->tenantResolver->resolve();

        $mergedContext = $this->sanitizer->sanitizeContext(
            [...$this->sharedContext, ...$context],
            $extraExcludes,
        );

        $payload = [
            'tenant_id' => $resolvedTenant,
            'event' => $event,
            'entity_type' => $entityType,
            'entity_id' => (string) $entityId,
            'actor_type' => $actor['type'] ?? null,
            'actor_id' => $actor['id'] ?? null,
            'old_values' => $oldValues !== [] ? $this->sanitizer->filterAttributes($oldValues, $extraExcludes) : null,
            'new_values' => $newValues !== [] ? $this->sanitizer->filterAttributes($newValues, $extraExcludes) : null,
            'context' => $mergedContext !== [] ? $mergedContext : null,
            'ip_address' => $requestMeta['ip_address'],
            'user_agent' => $requestMeta['user_agent'],
            'url' => $requestMeta['url'],
            'created_at' => now(),
        ];

        if ((bool) $this->config->get('audit-log.queue.enabled', false)) {
            $tries = (int) $this->config->get('audit-log.queue.tries', 3);
            /** @var list<int> $backoff */
            $backoff = array_values(array_map('intval', (array) $this->config->get('audit-log.queue.backoff', [5, 30, 120])));
            $job = new RecordAuditLogJob($payload, $tries, $backoff);

            $connection = $this->config->get('audit-log.queue.connection');
            if (is_string($connection) && $connection !== '') {
                $job->onConnection($connection);
            }

            $queueName = $this->config->get('audit-log.queue.name');
            if (is_string($queueName) && $queueName !== '') {
                $job->onQueue($queueName);
            }

            dispatch($job);

            return null;
        }

        /** @var AuditLog $created */
        $created = AuditLog::query()->create($payload);

        return $created;
    }

    private function resolveTenantIdForModel(Model $model): ?string
    {
        if (! (bool) $this->config->get('audit-log.tenancy.enabled', false)) {
            return $this->tenantResolver->resolve();
        }

        /** @var string $column */
        $column = $this->config->get('audit-log.tenancy.tenant_column', 'tenant_id');
        $modelTenant = $model->getAttribute($column);

        if (is_string($modelTenant) || is_int($modelTenant)) {
            return (string) $modelTenant;
        }

        return $this->tenantResolver->resolve();
    }
}
