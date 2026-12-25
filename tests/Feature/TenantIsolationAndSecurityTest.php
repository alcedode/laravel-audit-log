<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Feature;

use Alcedo\AuditLog\Exceptions\ImmutableAuditLogException;
use Alcedo\AuditLog\Exceptions\TenantIsolationException;
use Alcedo\AuditLog\Models\AuditLog;
use Alcedo\AuditLog\Services\AuditLogRepository;
use Alcedo\AuditLog\Tests\Fixtures\AuditableUser;
use Alcedo\AuditLog\Tests\TestCase;

final class TenantIsolationAndSecurityTest extends TestCase
{
    public function test_prevents_updating_or_deleting_audit_log_models(): void
    {
        $user = AuditableUser::query()->create([
            'name' => 'Maria',
            'email' => 'maria@example.com',
        ]);

        /** @var AuditLog $log */
        $log = AuditLog::query()->firstOrFail();

        $updateBlocked = false;
        try {
            $log->update(['event' => 'tampered']);
        } catch (ImmutableAuditLogException) {
            $updateBlocked = true;
        }
        $this->assertTrue($updateBlocked);

        $deleteBlocked = false;
        try {
            $log->delete();
        } catch (ImmutableAuditLogException) {
            $deleteBlocked = true;
        }
        $this->assertTrue($deleteBlocked);
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_enforces_strict_multi_tenant_isolation(): void
    {
        config()->set('audit-log.tenancy.enabled', true);
        config()->set('audit-log.tenancy.require_tenant_scope', true);

        AuditableUser::query()->create([
            'tenant_id' => 'tenant-a',
            'name' => 'Alice A',
            'email' => 'alice@a.test',
        ]);

        AuditableUser::query()->create([
            'tenant_id' => 'tenant-b',
            'name' => 'Bob B',
            'email' => 'bob@b.test',
        ]);

        /** @var AuditLogRepository $repo */
        $repo = app(AuditLogRepository::class);

        $tenantALogs = $repo->query(tenantId: 'tenant-a')->get();
        $tenantBLogs = $repo->query(tenantId: 'tenant-b')->get();

        $this->assertCount(1, $tenantALogs);
        $this->assertCount(1, $tenantBLogs);
        $this->assertSame('tenant-a', $tenantALogs->first()?->tenant_id);
        $this->assertSame('tenant-b', $tenantBLogs->first()?->tenant_id);

        // Querying without tenant ID must fail under strict tenant isolation
        $this->expectException(TenantIsolationException::class);
        $repo->query();
    }
}
