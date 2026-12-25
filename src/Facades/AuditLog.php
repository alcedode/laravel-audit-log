<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Facades;

use Alcedo\AuditLog\Models\AuditLog as AuditLogModel;
use Alcedo\AuditLog\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;

/**
 * @method static AuditLogger withContext(array<string, mixed> $context)
 * @method static void clearContext()
 * @method static ?AuditLogModel recordModelEvent(Model $model, string $event, array<string, mixed> $oldValues = [], array<string, mixed> $newValues = [], array<string, mixed> $context = [], list<string> $modelExcludes = [])
 * @method static ?AuditLogModel record(string $event, string $entityType, string|int $entityId, array<string, mixed> $oldValues = [], array<string, mixed> $newValues = [], array<string, mixed> $context = [], ?string $tenantId = null, list<string> $extraExcludes = [])
 *
 * @see \Alcedo\AuditLog\Services\AuditLogger
 */
final class AuditLog extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AuditLogger::class;
    }
}
