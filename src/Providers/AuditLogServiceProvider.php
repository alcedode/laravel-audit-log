<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Providers;

use Alcedo\AuditLog\Console\PruneAuditLogsCommand;
use Alcedo\AuditLog\Contracts\ActorResolverInterface;
use Alcedo\AuditLog\Contracts\TenantResolverInterface;
use Alcedo\AuditLog\Resolvers\LaravelAuthActorResolver;
use Alcedo\AuditLog\Resolvers\NullTenantResolver;
use Alcedo\AuditLog\Resolvers\RequestContextResolver;
use Alcedo\AuditLog\Services\AuditExporter;
use Alcedo\AuditLog\Services\AuditLogger;
use Alcedo\AuditLog\Services\AuditLogRepository;
use Alcedo\AuditLog\Services\AuditRetentionService;
use Alcedo\AuditLog\Support\SensitiveDataSanitizer;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

final class AuditLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/audit-log.php', 'audit-log');

        $this->app->singleton(ActorResolverInterface::class, static function (Application $app): ActorResolverInterface {
            return new LaravelAuthActorResolver($app->make(AuthFactory::class));
        });

        $this->app->singleton(TenantResolverInterface::class, static function (): TenantResolverInterface {
            return new NullTenantResolver();
        });

        $this->app->singleton(RequestContextResolver::class, static function (Application $app): RequestContextResolver {
            $config = $app->make(ConfigRepository::class);

            return new RequestContextResolver(
                captureIp: (bool) $config->get('audit-log.capture_ip', true),
                captureUserAgent: (bool) $config->get('audit-log.capture_user_agent', true),
                captureUrl: (bool) $config->get('audit-log.capture_url', true),
            );
        });

        $this->app->singleton(SensitiveDataSanitizer::class, static function (Application $app): SensitiveDataSanitizer {
            $config = $app->make(ConfigRepository::class);
            /** @var list<string> $excludes */
            $excludes = array_values(array_map('strval', (array) $config->get('audit-log.exclude', [])));
            $redacted = (string) $config->get('audit-log.redacted_value', '[REDACTED]');

            return new SensitiveDataSanitizer($excludes, $redacted);
        });

        $this->app->singleton(AuditLogger::class, static function (Application $app): AuditLogger {
            $request = $app->bound('request') ? $app->make('request') : null;

            return new AuditLogger(
                actorResolver: $app->make(ActorResolverInterface::class),
                tenantResolver: $app->make(TenantResolverInterface::class),
                requestContextResolver: $app->make(RequestContextResolver::class),
                sanitizer: $app->make(SensitiveDataSanitizer::class),
                config: $app->make(ConfigRepository::class),
                request: $request instanceof Request ? $request : null,
            );
        });

        $this->app->singleton(AuditLogRepository::class, static function (Application $app): AuditLogRepository {
            return new AuditLogRepository($app->make(ConfigRepository::class));
        });

        $this->app->singleton(AuditExporter::class);

        $this->app->singleton(AuditRetentionService::class, static function (Application $app): AuditRetentionService {
            return new AuditRetentionService($app->make(ConfigRepository::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/audit-log.php' => $this->app->configPath('audit-log.php'),
            ], 'audit-log-config');

            $this->publishes([
                __DIR__ . '/../../database/migrations' => $this->app->databasePath('migrations'),
            ], 'audit-log-migrations');

            $this->commands([
                PruneAuditLogsCommand::class,
            ]);
        }

        $config = $this->app->make(ConfigRepository::class);
        if ((bool) $config->get('audit-log.dashboard.enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
        }
    }
}
