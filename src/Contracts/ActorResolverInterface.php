<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Contracts;

interface ActorResolverInterface
{
    /**
     * Resolve the currently responsible actor as [type, id], or null when unauthenticated/system.
     *
     * @return array{type: string, id: string}|null
     */
    public function resolve(): ?array;
}
