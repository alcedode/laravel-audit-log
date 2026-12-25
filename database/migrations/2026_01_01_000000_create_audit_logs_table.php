<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        /** @var string $tableName */
        $tableName = config('audit-log.table', 'audit_logs');

        Schema::create($tableName, static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('tenant_id', 64)->nullable()->index();
            $table->string('event', 32)->index();
            $table->string('entity_type', 191);
            $table->string('entity_id', 64);
            $table->string('actor_type', 191)->nullable();
            $table->string('actor_id', 64)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['tenant_id', 'entity_type', 'entity_id'], 'audit_logs_tenant_entity_idx');
            $table->index(['tenant_id', 'created_at'], 'audit_logs_tenant_created_idx');
            $table->index(['actor_type', 'actor_id'], 'audit_logs_actor_idx');
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('audit-log.table', 'audit_logs');

        Schema::dropIfExists($tableName);
    }
};
