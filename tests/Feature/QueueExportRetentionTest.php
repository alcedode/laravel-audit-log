<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Feature;

use Alcedo\AuditLog\Jobs\RecordAuditLogJob;
use Alcedo\AuditLog\Models\AuditLog;
use Alcedo\AuditLog\Services\AuditExporter;
use Alcedo\AuditLog\Services\AuditLogRepository;
use Alcedo\AuditLog\Services\AuditRetentionService;
use Alcedo\AuditLog\Tests\Fixtures\AuditableUser;
use Alcedo\AuditLog\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class QueueExportRetentionTest extends TestCase
{
    public function test_dispatches_queue_job_when_async_mode_enabled(): void
    {
        Queue::fake();
        config()->set('audit-log.queue.enabled', true);
        config()->set('audit-log.queue.name', 'audit');

        AuditableUser::query()->create([
            'name' => 'Async User',
            'email' => 'async@example.com',
        ]);

        Queue::assertPushed(RecordAuditLogJob::class, static function (RecordAuditLogJob $job): bool {
            return $job->queue === 'audit' && $job->payload['event'] === 'created';
        });
    }

    public function test_exports_json_and_formula_safe_csv(): void
    {
        config()->set('audit-log.tenancy.enabled', true);

        AuditableUser::query()->create([
            'tenant_id' => '=CMD("calc")',
            'name' => 'Formula Test',
            'email' => 'csv@example.com',
        ]);

        /** @var AuditLogRepository $repo */
        $repo = app(AuditLogRepository::class);
        /** @var AuditExporter $exporter */
        $exporter = app(AuditExporter::class);

        $json = $exporter->toJson($repo->query());
        /** @var list<array<string, mixed>> $decoded */
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $decoded);
        $this->assertSame('created', $decoded[0]['event']);

        $csv = $exporter->toCsv($repo->query());
        // Formula injection payload in tenant_id must be prefixed with single quote
        $this->assertStringContainsString("'=CMD(", $csv);
    }

    public function test_retention_service_and_artisan_command_prune_old_records(): void
    {
        DB::table('audit_logs')->insert([
            [
                'tenant_id' => 't1',
                'event' => 'created',
                'entity_type' => AuditableUser::class,
                'entity_id' => '1',
                'created_at' => now()->subDays(400),
            ],
            [
                'tenant_id' => 't1',
                'event' => 'updated',
                'entity_type' => AuditableUser::class,
                'entity_id' => '1',
                'created_at' => now()->subDays(10),
            ],
        ]);

        /** @var AuditRetentionService $retention */
        $retention = app(AuditRetentionService::class);
        $this->assertSame(1, $retention->prune(days: 365, dryRun: true));
        $this->assertSame(2, AuditLog::query()->count());

        $this->artisan('audit-log:prune', ['--days' => '365'])
            ->assertExitCode(0);

        $this->assertSame(1, AuditLog::query()->count());
        $this->assertSame('updated', AuditLog::query()->first()?->event);
    }
}
