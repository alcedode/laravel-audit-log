<?php

declare(strict_types=1);

/**
 * Conceptual usage inside a Laravel application:
 *
 * 1. Add the Auditable trait to an Eloquent model:
 *
 *    use Alcedo\AuditLog\Traits\Auditable;
 *    class User extends Authenticatable {
 *        use Auditable;
 *        protected array $auditExclude = ['password', 'remember_token'];
 *    }
 *
 * 2. Update the model normally:
 *
 *    $user->update(['name' => 'Novo Nome']);
 *
 * 3. Query tenant-isolated history:
 *
 *    $logs = app(\Alcedo\AuditLog\Services\AuditLogRepository::class)
 *        ->forEntity(User::class, $user->id, tenantId: 'org-1');
 *
 *    $structured = $logs->first()->toStructuredArray();
 */

require __DIR__ . '/../vendor/autoload.php';

use Alcedo\AuditLog\Support\SensitiveDataSanitizer;

$sanitizer = new SensitiveDataSanitizer(['password', 'api_token']);
$cleaned = $sanitizer->sanitizeContext([
    'action' => 'profile_update',
    'password' => 'never-logged',
    'headers' => ['authorization' => 'Bearer secret'],
]);

echo json_encode($cleaned, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
