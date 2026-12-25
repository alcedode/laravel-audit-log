<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Unit;

use Alcedo\AuditLog\Support\SensitiveDataSanitizer;
use PHPUnit\Framework\TestCase;

final class SensitiveDataSanitizerTest extends TestCase
{
    public function test_strips_passwords_tokens_and_secrets_from_attributes(): void
    {
        $sanitizer = new SensitiveDataSanitizer(['password', 'remember_token']);

        $filtered = $sanitizer->filterAttributes([
            'name' => 'Ana',
            'password' => 's3cr3t',
            'api_token' => 'tok_live_123',
            'oauth_client_secret' => 'sec_999',
            'custom_blocked' => 'hidden',
        ], ['custom_blocked']);

        $this->assertSame(['name' => 'Ana'], $filtered);
    }

    public function test_recursively_redacts_sensitive_keys_in_context(): void
    {
        $sanitizer = new SensitiveDataSanitizer(['authorization']);

        $sanitized = $sanitizer->sanitizeContext([
            'reason' => 'support_ticket',
            'headers' => [
                'Authorization' => 'Bearer eyJ...',
                'X-Request-Id' => 'req-42',
            ],
            'nested' => [
                'user_password' => 'hunter2',
                'refresh_token' => 'ref_abc',
            ],
        ]);

        $this->assertSame('support_ticket', $sanitized['reason']);
        $this->assertSame('[REDACTED]', $sanitized['headers']['Authorization']);
        $this->assertSame('req-42', $sanitized['headers']['X-Request-Id']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['user_password']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['refresh_token']);
    }
}
