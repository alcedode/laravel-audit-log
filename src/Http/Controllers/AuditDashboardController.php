<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Http\Controllers;

use Alcedo\AuditLog\Contracts\TenantResolverInterface;
use Alcedo\AuditLog\Services\AuditExporter;
use Alcedo\AuditLog\Services\AuditLogRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Tenant-isolated Audit Log Dashboard API controller.
 * Enforces backend tenant scoping on every query and export so one organization
 * can never read another organization's audit trail.
 */
final readonly class AuditDashboardController
{
    public function __construct(
        private AuditLogRepository $repository,
        private AuditExporter $exporter,
        private TenantResolverInterface $tenantResolver,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->tenantResolver->resolve();
        $event = is_string($request->query('event')) && $request->query('event') !== '' ? $request->query('event') : null;
        $entityType = is_string($request->query('entity_type')) && $request->query('entity_type') !== '' ? $request->query('entity_type') : null;
        $actorId = is_string($request->query('actor_id')) && $request->query('actor_id') !== '' ? $request->query('actor_id') : null;
        $limit = min(100, max(1, (int) $request->query('limit', '25')));

        $query = $this->repository->query(
            tenantId: $tenantId,
            entityType: $entityType,
            event: $event,
            actorId: $actorId,
        );

        $logs = $query->limit($limit)->get();

        return new JsonResponse([
            'tenant_id' => $tenantId,
            'total' => $logs->count(),
            'data' => $logs->map(static fn ($log): array => $log->toStructuredArray())->values()->all(),
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $tenantId = $this->tenantResolver->resolve();
        $log = $this->repository->query(tenantId: $tenantId)->whereKey($id)->first();

        if ($log === null) {
            return new JsonResponse(['error' => 'Audit log entry not found.'], 404);
        }

        return new JsonResponse(['data' => $log->toStructuredArray()], 200);
    }

    public function export(Request $request): Response
    {
        $tenantId = $this->tenantResolver->resolve();
        $format = strtolower((string) $request->query('format', 'json'));
        $query = $this->repository->query(tenantId: $tenantId);

        if ($format === 'csv') {
            return new Response($this->exporter->toCsv($query), 200, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="audit-logs.csv"',
            ]);
        }

        return new Response($this->exporter->toJson($query), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="audit-logs.json"',
        ]);
    }
}
