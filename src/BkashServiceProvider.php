<?php

namespace Nafiur\Bkash;

use Illuminate\Support\ServiceProvider;
use Nafiur\Bkash\Console\BkashHealthCommand;
use Nafiur\Bkash\Console\BkashInstallCommand;

class BkashServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/bkash.php', 'bkash');

        $this->app->singleton('bkash', function ($app) {
            return new BkashManager($app['config']->get('bkash', []));
        });

        $this->app->alias('bkash', BkashManager::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/bkash.php' => config_path('bkash.php'),
        ], 'bkash-config');

        if (config('bkash.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/bkash.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                BkashInstallCommand::class,
                BkashHealthCommand::class,
            ]);
        }
    }
}
