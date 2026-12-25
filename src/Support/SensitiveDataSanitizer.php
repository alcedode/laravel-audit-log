<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Support;

/**
 * Strips excluded attributes and recursively redacts sensitive keys from context payloads.
 */
final readonly class SensitiveDataSanitizer
{
    /** @var list<string> */
    private array $excludedKeys;

    /**
     * @param  list<string>  $excludedKeys
     */
    public function __construct(
        array $excludedKeys = [],
        private string $redactedValue = '[REDACTED]',
    ) {
        $this->excludedKeys = array_values(array_unique(array_map(
            static fn (string $k): string => strtolower(trim($k)),
            $excludedKeys,
        )));
    }

    /**
     * Remove excluded attributes from model attribute arrays.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $additionalExcludes
     * @return array<string, mixed>
     */
    public function filterAttributes(array $attributes, array $additionalExcludes = []): array
    {
        $blocked = $this->mergedBlockedSet($additionalExcludes);
        $filtered = [];

        foreach ($attributes as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if ($this->isSensitiveKey($normalizedKey, $blocked)) {
                continue;
            }

            $filtered[$key] = is_array($value)
                ? $this->redactRecursive($value, $blocked)
                : $value;
        }

        return $filtered;
    }

    /**
     * Recursively redact sensitive keys in arbitrary context payloads.
     *
     * @param  array<string, mixed>  $context
     * @param  list<string>  $additionalExcludes
     * @return array<string, mixed>
     */
    public function sanitizeContext(array $context, array $additionalExcludes = []): array
    {
        $blocked = $this->mergedBlockedSet($additionalExcludes);

        /** @var array<string, mixed> $result */
        $result = $this->redactRecursive($context, $blocked);

        return $result;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  list<string>  $blocked
     * @return array<array-key, mixed>
     */
    private function redactRecursive(array $data, array $blocked): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey(strtolower($key), $blocked)) {
                $sanitized[$key] = $this->redactedValue;

                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->redactRecursive($value, $blocked)
                : $value;
        }

        return $sanitized;
    }

    /**
     * @param  list<string>  $additionalExcludes
     * @return list<string>
     */
    private function mergedBlockedSet(array $additionalExcludes): array
    {
        if ($additionalExcludes === []) {
            return $this->excludedKeys;
        }

        $extra = array_map(static fn (string $k): string => strtolower(trim($k)), $additionalExcludes);

        return array_values(array_unique([...$this->excludedKeys, ...$extra]));
    }

    /**
     * @param  list<string>  $blocked
     */
    private function isSensitiveKey(string $normalizedKey, array $blocked): bool
    {
        if (in_array($normalizedKey, $blocked, true)) {
            return true;
        }

        foreach (['password', 'secret', 'token', 'private_key', 'authorization', 'cookie'] as $needle) {
            if (str_contains($normalizedKey, $needle)) {
                return true;
            }
        }

        return false;
    }
}
