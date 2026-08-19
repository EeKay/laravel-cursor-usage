<?php

namespace EeKay\CursorUsage;

use EeKay\CursorUsage\Console\ShowCursorUsageCommand;
use EeKay\CursorUsage\Contracts\TokenResolver;
use EeKay\CursorUsage\Http\DashboardClient;
use EeKay\CursorUsage\Resolvers\ConfigTokenResolver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class CursorUsageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cursor-usage.php', 'cursor-usage');

        $this->app->singleton(TokenResolver::class, fn () => new ConfigTokenResolver);

        $this->app->singleton(DashboardClient::class, function ($app) {
            $config = $app['config']->get('cursor-usage');

            return new DashboardClient(
                baseUrl: (string) ($config['base_url'] ?? 'https://cursor.com'),
                timeout: (int) ($config['timeout'] ?? 20),
                userAgent: (string) ($config['user_agent'] ?? 'laravel-cursor-usage'),
            );
        });

        $this->app->singleton(CursorUsage::class, function ($app) {
            return new CursorUsage(
                $app->make(TokenResolver::class),
                $app->make(DashboardClient::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cursor-usage');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'cursor-usage');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cursor-usage.php' => config_path('cursor-usage.php'),
            ], 'cursor-usage-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/cursor-usage'),
            ], 'cursor-usage-views');

            $this->commands([
                ShowCursorUsageCommand::class,
            ]);
        }
    }
}
