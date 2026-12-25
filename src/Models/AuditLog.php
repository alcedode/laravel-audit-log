<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Models;

use Alcedo\AuditLog\Exceptions\ImmutableAuditLogException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Immutable (application-level) Eloquent model representing a recorded audit event.
 *
 * Security note: Application-level immutability prevents accidental or unauthorized
 * model updates/deletes in PHP code. For tamper-proof regulatory compliance, enforce
 * database-level permissions (e.g. revoking UPDATE/DELETE on the audit_logs table).
 *
 * @property int $id
 * @property ?string $tenant_id
 * @property string $event
 * @property string $entity_type
 * @property string $entity_id
 * @property ?string $actor_type
 * @property ?string $actor_id
 * @property ?array<string, mixed> $old_values
 * @property ?array<string, mixed> $new_values
 * @property ?array<string, mixed> $context
 * @property ?string $ip_address
 * @property ?string $user_agent
 * @property ?string $url
 * @property CarbonInterface $created_at
 */
final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'event',
        'entity_type',
        'entity_id',
        'actor_type',
        'actor_id',
        'old_values',
        'new_values',
        'context',
        'ip_address',
        'user_agent',
        'url',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('audit-log.table', 'audit_logs');

        return $table;
    }

    public function getConnectionName(): ?string
    {
        /** @var ?string $connection */
        $connection = config('audit-log.connection');

        return $connection ?? parent::getConnectionName();
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new ImmutableAuditLogException('Audit log records are immutable and cannot be updated.');
        });

        static::deleting(static function (): never {
            throw new ImmutableAuditLogException('Audit log records cannot be deleted directly. Use AuditRetentionService::prune().');
        });
    }

    /**
     * Build a structured diff array of changed attributes:
     * ['field' => ['old' => ..., 'new' => ...]]
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function changesDiff(): array
    {
        $old = is_array($this->old_values) ? $this->old_values : [];
        $new = is_array($this->new_values) ? $this->new_values : [];
        $keys = array_unique([...array_keys($old), ...array_keys($new)]);

        $diff = [];
        foreach ($keys as $key) {
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;
            if ($oldVal !== $newVal) {
                $diff[(string) $key] = [
                    'old' => $oldVal,
                    'new' => $newVal,
                ];
            }
        }

        return $diff;
    }

    /**
     * Produce a clean structured summary matching standard audit event payloads.
     *
     * @return array<string, mixed>
     */
    public function toStructuredArray(): array
    {
        $entityBasename = class_basename($this->entity_type);

        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'event' => $this->event,
            'entity' => $entityBasename,
            'entity_type' => $this->entity_type,
            'entity_id' => ctype_digit($this->entity_id) ? (int) $this->entity_id : $this->entity_id,
            'actor_type' => $this->actor_type,
            'actor_id' => $this->actor_id,
            'changes' => $this->changesDiff(),
            'context' => $this->context ?? [],
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForEntity(Builder $query, string $entityType, string|int $entityId): Builder
    {
        return $query
            ->where('entity_type', $entityType)
            ->where('entity_id', (string) $entityId);
    }
}
