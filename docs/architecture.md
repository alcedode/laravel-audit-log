# Architecture & Security Boundaries

## Overview

- **`Auditable` Trait**: Hooks Eloquent lifecycle events (`created`, `updated`, `deleted`, `restored`) and forwards sanitized diffs to `AuditLogger`.
- **`SensitiveDataSanitizer`**: Removes excluded attributes and recursively redacts keys matching sensitive names (`password`, `secret`, `token`, `private_key`, plus configurable lists).
- **`AuditLogRepository`**: Centralizes indexed queries and enforces mandatory `tenant_id` scoping when `audit-log.tenancy.require_tenant_scope` is enabled.
- **`RecordAuditLogJob`**: Optional queued writer with configurable retries and exponential backoff to decouple audit writes from hot request paths.
- **`AuditExporter`**: Streams rows via `cursor()` into JSON or CSV with formula-injection neutralization (`=`, `+`, `-`, `@`).

## Immutability Limitations

`AuditLog` blocks Eloquent `update()` and `delete()` calls by throwing `ImmutableAuditLogException`. **However, application-level immutability is not cryptographically tamper-proof**: a user or attacker with direct SQL access (e.g., DB superuser) can still modify or truncate rows. For strict compliance environments:

1. Use a dedicated database connection (`audit-log.connection`) whose DB role only has `INSERT` and `SELECT` privileges on `audit_logs` (with a separate maintenance role for scheduled retention pruning).
2. Ship audit logs to append-only / WORM external storage if regulatory tamper-evidence is required.
