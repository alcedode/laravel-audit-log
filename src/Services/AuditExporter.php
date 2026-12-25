<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Services;

use Alcedo\AuditLog\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

/**
 * Exports audit logs to JSON or CSV with CSV formula-injection protection.
 */
final class AuditExporter
{
    /**
     * @param  Builder<AuditLog>  $query
     */
    public function toJson(Builder $query, int $flags = JSON_PRETTY_PRINT): string
    {
        $records = [];

        foreach ($query->cursor() as $log) {
            $records[] = $log->toStructuredArray();
        }

        return json_encode($records, $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    public function toCsv(Builder $query): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Unable to open temporary stream for CSV export.');
        }

        fputcsv($stream, [
            'id',
            'tenant_id',
            'event',
            'entity',
            'entity_id',
            'actor_type',
            'actor_id',
            'changes',
            'ip_address',
            'created_at',
        ], ',', '"', '\\');

        foreach ($query->cursor() as $log) {
            $structured = $log->toStructuredArray();
            fputcsv($stream, [
                $this->neutralizeCsvCell((string) $structured['id']),
                $this->neutralizeCsvCell((string) ($structured['tenant_id'] ?? '')),
                $this->neutralizeCsvCell((string) $structured['event']),
                $this->neutralizeCsvCell((string) $structured['entity']),
                $this->neutralizeCsvCell((string) $structured['entity_id']),
                $this->neutralizeCsvCell((string) ($structured['actor_type'] ?? '')),
                $this->neutralizeCsvCell((string) ($structured['actor_id'] ?? '')),
                $this->neutralizeCsvCell(json_encode($structured['changes'], JSON_THROW_ON_ERROR)),
                $this->neutralizeCsvCell((string) ($structured['ip_address'] ?? '')),
                $this->neutralizeCsvCell((string) ($structured['created_at'] ?? '')),
            ], ',', '"', '\\');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }

    /**
     * Prevent spreadsheet formula injection (=, +, -, @, tab, CR) on exported CSV cells.
     */
    private function neutralizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
