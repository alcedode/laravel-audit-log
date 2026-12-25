<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Contracts;

interface TenantResolverInterface
{
    /**
     * Resolve the active tenant identifier, or null when not in a tenant context.
     */
    public function resolve(): ?string;
}
