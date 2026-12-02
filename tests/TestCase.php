<?php

namespace Nafiur\Bkash\Tests;

use Nafiur\Bkash\BkashServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [BkashServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // Required by the `web` middleware group (EncryptCookies) in callback route tests.
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // In-memory database for the persistence / sync tests.
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // The admin panel's default `auth` middleware has no user in tests.
        $app['config']->set('bkash.admin.middleware', ['web']);

        $app['config']->set('bkash.accounts.default', [
            'app_key' => 'test-app-key',
            'app_secret' => 'test-app-secret',
            'username' => 'test-user',
            'password' => 'test-pass',
            'callback_url' => 'https://example.com/bkash/callback',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
