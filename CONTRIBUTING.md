# Contributing

Contributions are welcome.

```bash
composer install
composer test
composer analyse
composer format:test
```

## Guidelines

- PHP 8.2+ with `declare(strict_types=1);` and PSR-12 formatting.
- Never log sensitive credentials, tokens, or secrets.
- Include security and tenant-isolation tests for any query or model changes.
- Use [Conventional Commits](https://www.conventionalcommits.org/).
