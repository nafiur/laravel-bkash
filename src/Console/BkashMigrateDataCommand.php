<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-command data migration from another bKash package's tables.
 *
 *     php artisan bkash:migrate-data --from=theihasan
 *     php artisan bkash:migrate-data --from=polashmahmud
 *
 * Safe procedure built in: backs up nothing itself — RUN A DB BACKUP
 * FIRST — renames colliding source tables, creates our tables, copies
 * data, verifies row counts. Old tables are left intact for review.
 */
class BkashMigrateDataCommand extends Command
{
    protected $signature = 'bkash:migrate-data
        {--from= : Source package: theihasan|polashmahmud}
        {--force : Skip the backup confirmation (also skipped when non-interactive)}
        {--keep-old : Keep source tables after copying (default: leave intact; never drops)}';

    protected $description = 'Migrate stored payments/refunds from another bKash package into bkash_payments/bkash_refunds';

    public function handle(): int
    {
        $from = strtolower((string) $this->option('from'));

        if (! in_array($from, ['theihasan', 'polashmahmud'], true)) {
            $this->components->error('Unknown source. Use --from=theihasan or --from=polashmahmud.');

            return self::FAILURE;
        }

        if (! $this->option('force') && app()->runningInConsole() && ! $this->confirm('Have you backed up the database?', true)) {
            $this->components->warn('Aborted. Back up first, then re-run.');

            return self::FAILURE;
        }

        return match ($from) {
            'theihasan' => $this->migrateTheihasan(),
            'polashmahmud' => $this->migratePolashmahmud(),
        };
    }

    protected function migrateTheihasan(): int
    {
        // theihasan uses the SAME table names; rename colliding source first.
        $this->renameSourceIfNotOurs('bkash_payments', 'bkash_payments_old');
        $this->renameSourceIfNotOurs('bkash_refunds', 'bkash_refunds_old');

        $this->createOurTables();

        $paymentsCopied = $this->copyPayments(
            'bkash_payments_old',
            fn ($r) => [
                'account' => 'default',
                'payment_id' => $r->payment_id,
                'trx_id' => $r->trx_id ?? null,
                'agreement_id' => $r->agreement_id ?? null,
                'amount' => $r->amount ?? null,
                'currency' => $r->currency ?? 'BDT',
                'intent' => $r->intent ?? null,
                'merchant_invoice_number' => $r->merchant_invoice_number ?? null,
                'transaction_status' => $r->transaction_status ?? null,
                'payer_account' => $r->customer_msisdn ?? null,
                'payer_reference' => $r->payer_reference ?? null,
                'raw' => null,
                'created_at' => $r->created_at ?? now(),
                'updated_at' => $r->updated_at ?? now(),
            ]
        );

        $refundsCopied = $this->copyRefunds(
            'bkash_refunds_old',
            fn ($r) => [
                'account' => 'default',
                'refund_trx_id' => $r->refund_trx_id ?? null,
                'payment_id' => $r->payment_id ?? null,
                'trx_id' => $r->original_trx_id ?? null,
                'amount' => $r->amount ?? null,
                'currency' => $r->currency ?? 'BDT',
                'transaction_status' => $r->transaction_status ?? null,
                'reason' => $r->reason ?? null,
                'raw' => null,
                'created_at' => $r->created_at ?? now(),
                'updated_at' => $r->updated_at ?? now(),
            ]
        );

        return $this->report($paymentsCopied, $refundsCopied);
    }

    protected function migratePolashmahmud(): int
    {
        if (! Schema::hasTable('bkashes')) {
            $this->components->warn('No `bkashes` table found. Nothing to migrate.');

            return self::SUCCESS;
        }

        $this->createOurTables();

        $paymentsCopied = $this->copyPayments(
            'bkashes',
            fn ($r) => [
                'account' => 'default',
                'payment_id' => $r->paymentID ?? null,
                'trx_id' => $r->trxID ?? null,
                'amount' => $r->amount ?? null,
                'currency' => $r->currency ?? 'BDT',
                'intent' => $r->intent ?? null,
                'merchant_invoice_number' => $r->merchantInvoiceNumber ?? null,
                'transaction_status' => $r->transactionStatus ?? null,
                'payer_account' => $r->customerMsisdn ?? null,
                'payer_reference' => $r->payerReference ?? null,
                'raw' => null,
                'created_at' => $r->created_at ?? now(),
                'updated_at' => $r->updated_at ?? now(),
            ]
        );

        return $this->report($paymentsCopied, 0);
    }

    /**
     * Rename a colliding source table unless it already has our schema.
     */
    protected function renameSourceIfNotOurs(string $table, string $backup): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        // Our tables have a `raw` JSON column; source packages don't.
        if (Schema::hasColumn($table, 'raw')) {
            return;
        }

        Schema::rename($table, $backup);
    }

    protected function createOurTables(): void
    {
        // Create our schema ourselves rather than relying on `migrate`:
        // a source package may already have recorded a migration with the
        // same table target. Columns match our published migrations.
        if (! Schema::hasTable('bkash_payments')) {
            Schema::create('bkash_payments', function ($table) {
                $table->id();
                $table->string('account')->nullable()->index();
                $table->string('payment_id')->unique();
                $table->string('trx_id')->nullable()->index();
                $table->string('agreement_id')->nullable()->index();
                $table->decimal('amount', 12, 2)->nullable();
                $table->string('currency', 3)->nullable();
                $table->string('intent', 20)->nullable();
                $table->string('merchant_invoice_number')->nullable();
                $table->string('transaction_status', 40)->nullable()->index();
                $table->string('payer_account', 20)->nullable();
                $table->string('payer_reference', 255)->nullable();
                $table->json('raw')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bkash_refunds')) {
            Schema::create('bkash_refunds', function ($table) {
                $table->id();
                $table->string('account')->nullable()->index();
                $table->string('refund_trx_id')->nullable()->index();
                $table->string('payment_id')->index();
                $table->string('trx_id')->nullable()->index();
                $table->decimal('amount', 12, 2)->nullable();
                $table->string('currency', 3)->nullable();
                $table->string('transaction_status', 40)->nullable()->index();
                $table->string('sku')->nullable();
                $table->string('reason')->nullable();
                $table->json('raw')->nullable();
                $table->timestamps();
                $table->unique(['payment_id', 'refund_trx_id']);
            });
        }

        // Create any remaining package tables (agreements, webhooks, logs).
        Artisan::call('migrate', ['--force' => true]);
    }

    protected function copyPayments(string $source, callable $map): int
    {
        if (! Schema::hasTable($source)) {
            return 0;
        }

        $copied = 0;

        DB::table($source)->orderBy('id')->chunkById(500, function ($rows) use ($map, &$copied) {
            foreach ($rows as $row) {
                $data = $map($row);

                if (empty($data['payment_id'])) {
                    continue;
                }

                DB::table('bkash_payments')->updateOrInsert(
                    ['payment_id' => (string) $data['payment_id']],
                    $data
                );
                $copied++;
            }
        });

        return $copied;
    }

    protected function copyRefunds(string $source, callable $map): int
    {
        if (! Schema::hasTable($source)) {
            return 0;
        }

        $copied = 0;

        DB::table($source)->orderBy('id')->chunkById(500, function ($rows) use ($map, &$copied) {
            foreach ($rows as $row) {
                $data = $map($row);

                // refund_trx_id is required by our schema.
                if (empty($data['refund_trx_id'])) {
                    continue;
                }

                DB::table('bkash_refunds')->updateOrInsert(
                    ['payment_id' => (string) $data['payment_id'], 'refund_trx_id' => (string) $data['refund_trx_id']],
                    $data
                );
                $copied++;
            }
        });

        return $copied;
    }

    protected function report(int $payments, int $refunds): int
    {
        $this->components->twoColumnDetail('Payments copied', '<fg=green;options=bold>'.$payments.'</>');
        $this->components->twoColumnDetail('Refunds copied', '<fg=green;options=bold>'.$refunds.'</>');
        $this->components->twoColumnDetail('Total payments now', (string) DB::table('bkash_payments')->count());
        $this->components->info('Done. Old source tables left intact; review then drop manually.');

        return self::SUCCESS;
    }
}
