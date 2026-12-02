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
        $app['config']->set('bkash.accounts.default', [
            'app_key' => 'test-app-key',
            'app_secret' => 'test-app-secret',
            'username' => 'test-user',
            'password' => 'test-pass',
            'callback_url' => 'https://example.com/bkash/callback',
        ]);
    }
}
