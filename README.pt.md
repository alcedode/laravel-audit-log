# laravel-audit-log (Português)

Pacote de auditoria para Laravel com filtragem de dados sensíveis, isolamento multi-tenant, processamento assíncrono em fila, exportação segura e políticas de retenção.

> [English Documentation](README.md)

## Instalação

```bash
composer require alcedode/laravel-audit-log
php artisan vendor:publish --tag=audit-log-config
php artisan migrate
```

## Utilização Rápida

Adicione o trait `Auditable` ao seu modelo Eloquent. Todas as criações, actualizações, eliminações lógicas (`SoftDeletes`) e restauros são registados automaticamente com `old_values`, `new_values`, actor, IP, User-Agent e contexto.

## Segurança e Limites de Imutabilidade

- Campos sensíveis (`password`, `token`, `secret`, `private_key`, etc.) são excluídos ou mascarados automaticamente.
- O modelo `AuditLog` bloqueia alterações e eliminações a nível da aplicação (`ImmutableAuditLogException`), mas **não é inviolável face a acesso directo à base de dados** — recomenda-se restringir permissões SQL (`REVOKE UPDATE, DELETE`) em produção.
- O modo estrito multi-tenant (`require_tenant_scope`) impede consultas sem `tenant_id`.

## Testes

```bash
composer test
composer analyse
composer format:test
```

## Licença

Licença MIT. Consulte [LICENSE](LICENSE).
