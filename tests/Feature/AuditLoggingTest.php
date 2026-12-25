<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Feature;

use Alcedo\AuditLog\Facades\AuditLog as AuditLogFacade;
use Alcedo\AuditLog\Models\AuditLog;
use Alcedo\AuditLog\Tests\Fixtures\AuditableUser;
use Alcedo\AuditLog\Tests\TestCase;

final class AuditLoggingTest extends TestCase
{
    public function test_records_create_update_soft_delete_and_restore_events(): void
    {
        AuditLogFacade::withContext(['source' => 'admin_panel']);

        $user = AuditableUser::query()->create([
            'name' => 'Nome Antigo',
            'email' => 'ana@example.com',
            'password' => 'super-secret-pass',
            'api_token' => 'tok_12345',
            'internal_secret_note' => 'do-not-log',
        ]);

        $user->update(['name' => 'Novo Nome']);
        $user->delete();
        $user->restore();

        $logs = AuditLog::query()->orderBy('id')->get();
        $this->assertCount(4, $logs);
        $this->assertSame(['created', 'updated', 'soft_deleted', 'restored'], $logs->pluck('event')->all());

        // Check created record excluded sensitive attributes
        $created = $logs[0];
        $this->assertArrayNotHasKey('password', $created->new_values ?? []);
        $this->assertArrayNotHasKey('api_token', $created->new_values ?? []);
        $this->assertArrayNotHasKey('internal_secret_note', $created->new_values ?? []);
        $this->assertSame(['source' => 'admin_panel'], $created->context);

        // Check structured diff on update matches expected contract
        $updated = $logs[1]->toStructuredArray();
        $this->assertSame('updated', $updated['event']);
        $this->assertSame('AuditableUser', $updated['entity']);
        $this->assertSame($user->id, $updated['entity_id']);
        $this->assertSame([
            'name' => [
                'old' => 'Nome Antigo',
                'new' => 'Novo Nome',
            ],
        ], $updated['changes']);
    }

    public function test_skips_update_log_when_only_sensitive_fields_change(): void
    {
        $user = AuditableUser::query()->create([
            'name' => 'Carlos',
            'email' => 'carlos@example.com',
            'password' => 'old-pass',
        ]);

        $user->update(['password' => 'new-pass', 'api_token' => 'new-token']);

        // Only the initial created event should exist
        $this->assertSame(1, AuditLog::query()->count());
    }
}
