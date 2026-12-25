<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Resolvers;

use Alcedo\AuditLog\Contracts\TenantResolverInterface;

final class NullTenantResolver implements TenantResolverInterface
{
    public function resolve(): ?string
    {
        return null;
    }
}
