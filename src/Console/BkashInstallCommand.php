<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Nafiur\Bkash\BkashServiceProvider;

class BkashInstallCommand extends Command
{
    protected $signature = 'bkash:install
        {--force : Overwrite the config file if it already exists}';

    protected $description = 'Publish the bKash config file and show setup instructions';

    public function handle(): int
    {
        if (! $this->option('force') && file_exists(config_path('bkash.php'))) {
            $this->components->twoColumnDetail(
                'config/bkash.php',
                '<fg=yellow;options=bold>ALREADY PUBLISHED</> (use --force to overwrite)'
            );
        } else {
            $this->components->info('Publishing bKash configuration...');

            $this->call('vendor:publish', [
                '--provider' => BkashServiceProvider::class,
                '--tag' => 'bkash-config',
                '--force' => true,
            ]);
        }

        $this->newLine();
        $this->components->info('Add the following to your .env file:');

        $envStub = [
            'BKASH_SANDBOX=true',
            'BKASH_APP_KEY=your-app-key',
            'BKASH_APP_SECRET=your-app-secret',
            'BKASH_USERNAME=your-username',
            'BKASH_PASSWORD=your-password',
            '# Optional:',
            'BKASH_CALLBACK_URL=https://your-app.test/bkash/callback',
        ];

        foreach ($envStub as $line) {
            $this->line('  ' . $line);
        }

        $this->newLine();
        $this->components->info('Next steps:');

        foreach ([
            'Get credentials from the bKash merchant panel (or the sandbox portal during development).',
            'Run `php artisan bkash:health` to verify your configuration.',
            'Create your first payment: Bkash::payment()->create([...]).',
        ] as $step) {
            $this->line('  - ' . $step);
        }

        return self::SUCCESS;
    }
}
