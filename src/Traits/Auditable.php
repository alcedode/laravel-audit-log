<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Traits;

use Alcedo\AuditLog\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Add automatic audit trail recording to any Eloquent model.
 *
 * Optional model properties:
 * - protected array $auditExclude = ['secret_field'];
 * - protected array $auditEvents = ['created', 'updated', 'deleted', 'restored'];
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(static function (Model $model): void {
            if (! self::shouldAuditEvent($model, 'created')) {
                return;
            }

            app(AuditLogger::class)->recordModelEvent(
                model: $model,
                event: 'created',
                oldValues: [],
                newValues: $model->getAttributes(),
                modelExcludes: self::resolveModelAuditExcludes($model),
            );
        });

        static::updated(static function (Model $model): void {
            if (! self::shouldAuditEvent($model, 'updated')) {
                return;
            }

            $changes = $model->getChanges();

            // Skip synthetic update emitted by SoftDeletes::restore() when only deleted_at/updated_at changed
            if (method_exists($model, 'getDeletedAtColumn')) {
                $deletedAtCol = $model->getDeletedAtColumn();
                $nonLifecycleKeys = array_diff(array_keys($changes), [$deletedAtCol, $model->getUpdatedAtColumn()]);
                if ($nonLifecycleKeys === [] && array_key_exists($deletedAtCol, $changes)) {
                    return;
                }
            }

            $oldValues = [];

            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            app(AuditLogger::class)->recordModelEvent(
                model: $model,
                event: 'updated',
                oldValues: $oldValues,
                newValues: $changes,
                modelExcludes: self::resolveModelAuditExcludes($model),
            );
        });

        static::deleted(static function (Model $model): void {
            if (! self::shouldAuditEvent($model, 'deleted')) {
                return;
            }

            $isSoftDelete = method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting();

            app(AuditLogger::class)->recordModelEvent(
                model: $model,
                event: $isSoftDelete ? 'soft_deleted' : 'deleted',
                oldValues: $model->getOriginal(),
                newValues: [],
                context: ['soft_delete' => $isSoftDelete],
                modelExcludes: self::resolveModelAuditExcludes($model),
            );
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(static function (Model $model): void {
                if (! self::shouldAuditEvent($model, 'restored')) {
                    return;
                }

                app(AuditLogger::class)->recordModelEvent(
                    model: $model,
                    event: 'restored',
                    oldValues: [],
                    newValues: $model->getAttributes(),
                    modelExcludes: self::resolveModelAuditExcludes($model),
                );
            });
        }
    }

    /**
     * @return list<string>
     */
    private static function resolveModelAuditExcludes(Model $model): array
    {
        if (property_exists($model, 'auditExclude') && is_array($model->auditExclude)) {
            return array_values(array_map('strval', $model->auditExclude));
        }

        return [];
    }

    private static function shouldAuditEvent(Model $model, string $event): bool
    {
        if (property_exists($model, 'auditEvents') && is_array($model->auditEvents)) {
            return in_array($event, $model->auditEvents, true);
        }

        return true;
    }
}
