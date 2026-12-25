<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Resolvers;

use Alcedo\AuditLog\Contracts\ActorResolverInterface;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

final readonly class LaravelAuthActorResolver implements ActorResolverInterface
{
    public function __construct(
        private AuthFactory $auth,
    ) {
    }

    public function resolve(): ?array
    {
        $guard = $this->auth->guard();
        $user = $guard->user();

        if ($user === null) {
            return null;
        }

        $identifier = $user->getAuthIdentifier();
        if (! is_string($identifier) && ! is_int($identifier)) {
            return null;
        }

        return [
            'type' => $user::class,
            'id' => (string) $identifier,
        ];
    }
}
