# laravel-audit-log

[![Tests](https://github.com/alcedode/laravel-audit-log/actions/workflows/tests.yml/badge.svg)](https://github.com/alcedode/laravel-audit-log/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/PHP-%5E8.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)](https://react.dev/)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-2-9553E9)](https://inertiajs.com/)
[![TypeScript](https://img.shields.io/badge/TypeScript-Strict-3178C6?logo=typescript&logoColor=white)](https://www.typescriptlang.org/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%208-2A5298)](phpstan.neon)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Latest Release](https://img.shields.io/github/v/release/alcedode/laravel-audit-log)](https://github.com/alcedode/laravel-audit-log/releases)

Security-focused, multi-tenant audit logging package for Laravel applications with sensitive-field filtering, async queueing, formula-safe exports, retention policies, and an integrated React + Inertia.js + TypeScript audit dashboard.

> [Versão em Português](README.pt.md)

## Tech Stack & Verified Test Coverage

| Layer | Technologies | Verification |
| --- | --- | --- |
| Backend Package | PHP 8.2–8.4 (`strict_types`), Laravel 11/12, Eloquent, Queues | 10 PHPUnit tests (40 assertions), PHPStan Level 8, Pint PSR-12 |
| Full-Stack UI | React 19, Inertia.js 2, TypeScript (strict), Tailwind CSS 4, Vite 6 | `tsc --noEmit`, Vitest + React Testing Library, `vite build` |

| Promised Capability | Verified In |
| --- | --- |
| Sensitive-field filtering & recursive redaction (`password`, `token`, `secret`, `authorization`) | [`tests/Unit/SensitiveDataSanitizerTest.php`](tests/Unit/SensitiveDataSanitizerTest.php) |
| Model lifecycle auditing (`created`, `updated`, `soft_deleted`, `restored`) & before/after diffs | [`tests/Feature/AuditLoggingTest.php`](tests/Feature/AuditLoggingTest.php) |
| Strict multi-tenant isolation & application-level immutability enforcement | [`tests/Feature/TenantIsolationAndSecurityTest.php`](tests/Feature/TenantIsolationAndSecurityTest.php) |
| Cross-tenant HTTP API isolation (`404` on other tenant's event ID) & tenant-scoped CSV export | [`tests/Feature/AuditDashboardControllerTest.php`](tests/Feature/AuditDashboardControllerTest.php) |
| Queued async writes, CSV formula-injection neutralization, & retention pruning (`audit-log:prune`) | [`tests/Feature/QueueExportRetentionTest.php`](tests/Feature/QueueExportRetentionTest.php) |
| React + Inertia Audit Timeline & Diff Inspector UI | [`resources/js/__tests__/AuditDashboard.test.tsx`](resources/js/__tests__/AuditDashboard.test.tsx) |

## Problem It Solves

Production applications need a reliable audit trail of who changed what, when, and from where—without leaking passwords or tokens into logs, without exposing one tenant's history to another, and without blocking critical HTTP requests. `alcedode/laravel-audit-log` provides model-level and custom event auditing with strict tenant isolation, sensitive-data redaction, queued writes, safe exports, and retention pruning.

## Requirements

- PHP `^8.2`
- Laravel `^11.0` or `^12.0`

## Installation

```bash
composer require alcedode/laravel-audit-log
php artisan vendor:publish --tag=audit-log-config
php artisan migrate
```

## Quick Start

Add the `Auditable` trait to any Eloquent model:

```php
use Alcedo\AuditLog\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    use Auditable;

    protected array $auditExclude = ['internal_notes'];
}
```

When a model is updated:

```php
$user->update(['name' => 'Novo Nome']);
```

Calling `$auditLog->toStructuredArray()` yields:

```json
{
    "event": "updated",
    "entity": "User",
    "entity_id": 15,
    "changes": {
        "name": {
            "old": "Nome Antigo",
            "new": "Novo Nome"
        }
    }
}
```

## API Reference

- `Alcedo\AuditLog\Traits\Auditable` — automatic `created`, `updated`, `deleted` / `soft_deleted`, `restored` tracking.
- `Alcedo\AuditLog\Facades\AuditLog` — attach shared context (`withContext()`) or record custom events (`record()`).
- `Alcedo\AuditLog\Services\AuditLogRepository` — indexed, tenant-isolated history queries (`query()`, `forEntity()`).
- `Alcedo\AuditLog\Services\AuditExporter` — streaming JSON and formula-safe CSV export (`toJson()`, `toCsv()`).
- `Alcedo\AuditLog\Services\AuditRetentionService` & `php artisan audit-log:prune` — retention policy enforcement.

## Advanced Examples

### Strict Multi-Tenant Isolation

Enable `audit-log.tenancy.enabled = true` and `audit-log.tenancy.require_tenant_scope = true`, bind `TenantResolverInterface`, and query via `AuditLogRepository`:

```php
$logs = $repository->query(tenantId: $currentTenantId, event: 'updated')->paginate(50);
```

Omitting `$tenantId` throws `TenantIsolationException`.

### Retention Pruning

```bash
php artisan audit-log:prune --days=365 --dry-run
php artisan audit-log:prune --days=365 --tenant=org-1
```

## Configuration

All options (table name, DB connection, excluded fields, IP/User-Agent capture, tenancy, queue connection/retries/backoff, retention days) live in `config/audit-log.php`.

## Error Handling

- `ImmutableAuditLogException` — thrown on attempts to update or delete an `AuditLog` model instance.
- `TenantIsolationException` — thrown when querying without a tenant ID under strict tenant mode.

## Security

- Automatically excludes `password`, `token`, `secret`, `private_key`, `authorization`, `cookie`, and custom fields.
- Neutralizes CSV formula injection (`=`, `+`, `-`, `@`) on exports.
- **Immutability boundary**: Application-level hooks prevent Eloquent mutations, but do not stop direct SQL superuser modifications. See [docs/architecture.md](docs/architecture.md) and [SECURITY.md](SECURITY.md).

## Full-Stack Audit Dashboard (Laravel + React + Inertia + TypeScript + Tailwind + Vite)

Enable the tenant-isolated Audit Dashboard API in `config/audit-log.php` (`'dashboard' => ['enabled' => true, 'middleware' => ['web', 'auth']]`), then build the frontend:

```bash
composer test
composer analyse
composer format:test

npm install
npm run typecheck
npm run test
npm run build
```

## Compatibility

- Tested locally on PHP `8.4.28` with Laravel `12.x` (Orchestra Testbench `10.x`, SQLite).
- CI matrix configured for PHP `8.2`, `8.3`, `8.4` and Laravel `11.*`, `12.*`.

## Roadmap

- Optional cryptographic hash-chaining per tenant stream.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT License. See [LICENSE](LICENSE).
