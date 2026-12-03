<?php

namespace Nafiur\Bkash;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Nafiur\Bkash\Console\BkashHealthCommand;
use Nafiur\Bkash\Console\BkashInstallCommand;
use Nafiur\Bkash\Console\BkashMigrateDataCommand;
use Nafiur\Bkash\Console\BkashProductionCheckCommand;
use Nafiur\Bkash\Console\BkashReconcileCommand;
use Nafiur\Bkash\Console\BkashSyncPaymentsCommand;
use Nafiur\Bkash\Console\BkashWebhookSimulateCommand;

class BkashServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bkash.php', 'bkash');

        $this->app->singleton('bkash', function ($app) {
            return new BkashManager($app['config']->get('bkash', []));
        });

        $this->app->alias('bkash', BkashManager::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/bkash.php' => config_path('bkash.php'),
        ], 'bkash-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
        ], 'bkash-migrations');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'bkash');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/bkash'),
        ], 'bkash-views');

        $this->publishes([
            __DIR__.'/../stubs/PaymentWebhookListener.php' => app_path('Listeners/PaymentWebhookListener.php'),
            __DIR__.'/../stubs/BkashPaymentSuccessful.php' => app_path('Notifications/BkashPaymentSuccessful.php'),
        ], 'bkash-stubs');

        $this->publishes([
            __DIR__.'/../.env.production.example' => base_path('.env.production.example'),
        ], 'bkash-env');

        $this->registerAdminGate();

        if (config('bkash.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/bkash.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                BkashInstallCommand::class,
                BkashHealthCommand::class,
                BkashSyncPaymentsCommand::class,
                BkashMigrateDataCommand::class,
                BkashReconcileCommand::class,
                BkashWebhookSimulateCommand::class,
                BkashProductionCheckCommand::class,
            ]);
        }
    }

    /**
     * Sensible default for the admin `can:view-bkash-admin` ability.
     *
     * Any authenticated user can view when there's no `is_admin` flag;
     * an `is_admin` attribute restricts access; a `canAccessBkashAdmin()`
     * method or `can:` check takes precedence. The host app can always
     * re-define `view-bkash-admin` to fully control access (app providers
     * boot after package providers, so their definition wins).
     */
    protected function registerAdminGate(): void
    {
        Gate::define('view-bkash-admin', function ($user) {
            if (method_exists($user, 'canAccessBkashAdmin')) {
                return (bool) $user->canAccessBkashAdmin();
            }

            if (isset($user->is_admin)) {
                return (bool) $user->is_admin;
            }

            return true;
        });
    }
}
