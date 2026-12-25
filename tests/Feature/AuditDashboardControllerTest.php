<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Feature;

use Alcedo\AuditLog\Contracts\TenantResolverInterface;
use Alcedo\AuditLog\Models\AuditLog;
use Alcedo\AuditLog\Tests\Fixtures\AuditableUser;
use Alcedo\AuditLog\Tests\TestCase;

final class AuditDashboardControllerTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('audit-log.tenancy.enabled', true);
        $app['config']->set('audit-log.tenancy.require_tenant_scope', true);
        $app['config']->set('audit-log.dashboard.enabled', true);
        $app['config']->set('audit-log.dashboard.middleware', []);
    }

    public function test_dashboard_api_enforces_tenant_isolation_on_list_show_and_export(): void
    {
        AuditableUser::query()->create(['tenant_id' => 'org-alpha', 'name' => 'Alpha User', 'email' => 'a@alpha.test']);
        AuditableUser::query()->create(['tenant_id' => 'org-beta', 'name' => 'Beta User', 'email' => 'b@beta.test']);

        /** @var AuditLog $betaLog */
        $betaLog = AuditLog::query()->where('tenant_id', 'org-beta')->firstOrFail();

        $this->app?->singleton(TenantResolverInterface::class, static fn () => new class () implements TenantResolverInterface {
            public function resolve(): string
            {
                return 'org-alpha';
            }
        });

        $list = $this->getJson('/audit-log/api/events');
        $list->assertStatus(200);
        $list->assertJson(['tenant_id' => 'org-alpha', 'total' => 1]);

        // Cross-tenant access to org-beta's log ID MUST return 404
        $this->getJson("/audit-log/api/events/{$betaLog->id}")->assertStatus(404);

        // Export only contains org-alpha
        $csv = $this->get('/audit-log/api/export?format=csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('org-alpha', (string) $csv->getContent());
        $this->assertStringNotContainsString('org-beta', (string) $csv->getContent());
    }
}
