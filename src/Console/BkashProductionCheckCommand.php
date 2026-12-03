<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Production-hardening audit. Read-only: checks environment, credentials,
 * security defaults, scheduling prerequisites, persistence and admin
 * access, then prints actionable warnings + ready-to-paste snippets.
 *
 *     php artisan bkash:production-check
 */
class BkashProductionCheckCommand extends Command
{
    protected $signature = 'bkash:production-check';

    protected $description = 'Audit the app for production hardening (non-destructive)';

    public function handle(): int
    {
        $issues = [];

        $this->components->info('bKash production hardening audit');

        // --- Environment ---
        $this->section('Environment');
        $appEnv = (string) app()->environment();
        $appDebug = (bool) config('app.debug');
        $appUrl = (string) config('app.url');

        $this->check($appEnv === 'production', 'APP_ENV=production', "APP_ENV is [{$appEnv}].", $issues);
        $this->check(! $appDebug, 'APP_DEBUG=false', 'APP_DEBUG is on — turn it off in production.', $issues);
        $this->check(str_starts_with($appUrl, 'https://'), 'APP_URL is HTTPS', "APP_URL is [{$appUrl}].", $issues);
        $this->check(! empty(config('app.key')), 'APP_KEY set', 'APP_KEY empty — run php artisan key:generate.', $issues);
        $this->check((bool) config('session.secure_cookie'), 'SESSION_SECURE_COOKIE=true', 'Set SESSION_SECURE_COOKIE=true.', $issues, warnOnly: true);

        // --- bKash credentials ---
        $this->section('bKash credentials');
        $account = (string) config('bkash.default', 'default');
        $creds = (array) config("bkash.accounts.{$account}", []);
        $sandbox = (bool) config('bkash.sandbox', true);

        $this->check(! $sandbox, 'BKASH_SANDBOX=false', 'Still in sandbox mode! Use production merchant + BKASH_SANDBOX=false.', $issues);
        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            $this->check(! empty($creds[$key]), 'BKASH_'.strtoupper($key).' set', ucfirst($key).' missing.', $issues);
        }
        $callback = (string) ($creds['callback_url'] ?? '');
        $this->check($callback !== '' && str_starts_with($callback, 'https://'), 'callback URL HTTPS', "callback_url [{$callback}].", $issues, warnOnly: true);

        // --- Cache / queue (scheduling + token locks) ---
        $this->section('Cache & queue');
        $cacheStore = (string) config('cache.default', 'file');
        $queue = (string) config('queue.default', 'sync');
        $this->check(! in_array($cacheStore, ['file', 'array', 'null'], true), 'durable cache store', "cache.default is [{$cacheStore}]; use redis/memcached in production.", $issues, warnOnly: true);
        $this->check($queue !== 'sync', 'async queue', 'queue.default is [sync]; consider redis + a worker.', $issues, warnOnly: true);

        // --- Security features ---
        $this->section('Security');
        $adminMiddleware = (array) config('bkash.admin.middleware', []);
        $this->check(in_array('auth', $adminMiddleware, true), 'admin requires auth', 'bkash.admin.middleware lacks `auth`.', $issues);
        $this->check(in_array('can:view-bkash-admin', $adminMiddleware, true) || count($adminMiddleware) > 1, 'admin ability guarded', 'Add can:view-bkash-admin (auto-gate registered) for RBAC.', $issues, warnOnly: true);
        $this->check((bool) config('bkash.logging.database', false), 'audit log table', 'Optional: set BKASH_LOG_DATABASE=true (bkash_logs).', $issues, warnOnly: true);

        // --- Persistence tables ---
        $this->section('Persistence');
        if (config('bkash.features.persist_payments', false)) {
            foreach (['bkash_payments', 'bkash_refunds', 'bkash_agreements', 'bkash_webhooks', 'bkash_logs'] as $table) {
                $exists = Schema::hasTable($table);
                $this->check($exists, "table {$table}", "Missing table {$table}.", $issues, warnOnly: $table === 'bkash_logs');
            }
        } else {
            $this->components->warn('BKASH_PERSIST_PAYMENTS disabled; persistence + reconcile + admin data off.');
        }

        // --- Recommendations ---
        $this->section('Recommended');
        $this->line('  • php artisan vendor:publish --tag=bkash-migrations && php artisan migrate --force');
        $this->line('  • php artisan vendor:publish --tag=bkash-env   # production env template');
        $this->line('  • php artisan bkash:health --live              # real token check (≤2 grant/hour!)');
        $this->line('  • php artisan schedule:work                    # run scheduler');
        $this->newLine();
        $this->line('  # routes/console.php');
        $this->line("  Schedule::command('bkash:sync-payments --limit=200')->everyTenMinutes();");
        $this->line("  Schedule::command('bkash:reconcile --days=1')->dailyAt('03:00');");
        $this->line('  // optional bkash_logs retention purge');

        $this->newLine();

        if ($issues === []) {
            $this->components->info('Production hardening looks good.');

            return self::SUCCESS;
        }

        $this->components->warn(count($issues).' item(s) need attention:');
        foreach ($issues as $issue) {
            $this->components->twoColumnDetail('  <fg=yellow>!</> '.$issue, '');
        }

        return self::SUCCESS; // audit is advisory; never blocks
    }

    protected function section(string $title): void
    {
        $this->newLine();
        $this->line('  <fg=cyan;options=bold>'.$title.'</>');
    }

    protected function check(bool $ok, string $label, string $hint, array &$issues, bool $warnOnly = false): void
    {
        if ($ok) {
            $this->components->twoColumnDetail('  '.$label, '<fg=green;options=bold>OK</>');

            return;
        }

        $this->components->twoColumnDetail('  '.$label, '<fg=yellow;options=bold>WARN</>'.($hint ? ' — '.$hint : ''));

        if (! $warnOnly && $hint !== '') {
            $issues[] = $hint;
        }
    }
}
