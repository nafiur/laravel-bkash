<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Nafiur\Bkash\Client\TokenManager;
use Nafiur\Bkash\Exceptions\BkashAuthException;

class BkashHealthCommand extends Command
{
    protected $signature = 'bkash:health
        {--account= : Check a specific account instead of the default}
        {--live : Also request a real token (counts against bKash\'s 2 grant calls/hour limit)}';

    protected $description = 'Check bKash configuration completeness and (optionally) API connectivity';

    public function handle(): int
    {
        $account = (string) ($this->option('account') ?: config('bkash.default', 'default'));
        $credentials = config("bkash.accounts.{$account}");

        $this->components->twoColumnDetail('Account', $account);

        if (! is_array($credentials)) {
            $this->components->error("bKash account [{$account}] is not configured.");

            return self::FAILURE;
        }

        $healthy = true;

        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            $set = ! empty($credentials[$key]);

            $this->components->twoColumnDetail(
                str_replace('_', ' ', ucfirst($key)),
                $set ? '<fg=green;options=bold>SET</>' : '<fg=red;options=bold>MISSING</>'
            );

            $healthy = $healthy && $set;
        }

        $sandbox = (bool) config('bkash.sandbox', true);

        $this->components->twoColumnDetail(
            'Mode',
            $sandbox ? '<fg=yellow;options=bold>sandbox</>' : 'production'
        );
        $this->components->twoColumnDetail(
            'API version',
            (string) ($credentials['api_version'] ?? config('bkash.api_version', 'v2'))
        );
        $this->components->twoColumnDetail(
            'Base URL',
            (string) ($sandbox ? config('bkash.urls.sandbox') : config('bkash.urls.production'))
        );

        if ($healthy && $this->option('live')) {
            $this->components->info('Requesting a live token from bKash (rate limited to 2 grant calls/hour)...');
            $healthy = $this->checkLiveToken($account);
        }

        if ($healthy) {
            $this->components->info('bKash configuration looks good.');
        } else {
            $this->components->error('bKash configuration is incomplete.');
        }

        return $healthy ? self::SUCCESS : self::FAILURE;
    }

    protected function checkLiveToken(string $account): bool
    {
        try {
            (new TokenManager(config('bkash'), $account))->getToken();

            $this->components->twoColumnDetail('Live token', '<fg=green;options=bold>OK</>');

            return true;
        } catch (BkashAuthException $e) {
            $this->components->twoColumnDetail('Live token', '<fg=red;options=bold>FAILED</>');
            $this->components->error($e->getMessage());

            return false;
        }
    }
}
