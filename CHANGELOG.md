# Changelog

All notable changes to `alcedode/laravel-audit-log` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-25

### Added
- `Auditable` Eloquent trait tracking `created`, `updated`, `deleted` / `soft_deleted`, and `restored` events.
- `AuditLog` immutable model with structured diff generation (`changesDiff()` and `toStructuredArray()`).
- `SensitiveDataSanitizer` stripping passwords, tokens, secrets, and custom excluded fields recursively.
- Multi-tenant isolation via `TenantResolverInterface` and strict `require_tenant_scope` repository enforcement.
- Asynchronous queue dispatch (`RecordAuditLogJob`) with configurable retries and backoff.
- `AuditExporter` supporting JSON and formula-safe CSV export.
- `AuditRetentionService` and `audit-log:prune` Artisan command with `--dry-run` and `--tenant` filters.
