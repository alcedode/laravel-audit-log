<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Resolvers;

use Illuminate\Http\Request;

final readonly class RequestContextResolver
{
    public function __construct(
        private bool $captureIp = true,
        private bool $captureUserAgent = true,
        private bool $captureUrl = true,
    ) {
    }

    /**
     * @return array{ip_address: ?string, user_agent: ?string, url: ?string}
     */
    public function resolve(?Request $request): array
    {
        if ($request === null) {
            return [
                'ip_address' => null,
                'user_agent' => null,
                'url' => null,
            ];
        }

        return [
            'ip_address' => $this->captureIp ? $request->ip() : null,
            'user_agent' => $this->captureUserAgent ? $request->userAgent() : null,
            'url' => $this->captureUrl ? $request->fullUrl() : null,
        ];
    }
}
