<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Jobs;

use Alcedo\AuditLog\Models\AuditLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class RecordAuditLogJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 30, 120];

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<int>  $backoff
     */
    public function __construct(
        public readonly array $payload,
        int $tries = 3,
        array $backoff = [5, 30, 120],
    ) {
        $this->tries = $tries;
        $this->backoff = $backoff;
    }

    public function handle(): void
    {
        AuditLog::query()->create($this->payload);
    }
}
