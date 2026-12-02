<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Models\BkashPayment;

/**
 * Re-syncs unresolved (Initiated/Authorized) payments against
 * the Query Payment API, per official timeout-recovery guidance.
 */
class BkashSyncPaymentsCommand extends Command
{
    protected $signature = 'bkash:sync-payments
        {--limit=100 : Maximum number of payments to sync}
        {--account= : Sync payments of a specific account}';

    protected $description = 'Query bKash for unresolved payments and update their stored status';

    public function handle(): int
    {
        if (! config('bkash.features.persist_payments', false)) {
            $this->components->warn('Payment persistence is disabled (BKASH_PERSIST_PAYMENTS). Nothing to sync.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));
        $account = $this->option('account') ? (string) $this->option('account') : null;

        $query = BkashPayment::query()
            ->whereIn('transaction_status', ['Initiated', 'Authorized'])
            ->orderBy('id');

        if ($account !== null) {
            $query->where('account', $account);
        }

        $payments = $query->limit($limit)->get();

        if ($payments->isEmpty()) {
            $this->components->info('No unresolved payments to sync.');

            return self::SUCCESS;
        }

        $updated = 0;
        $unchanged = 0;
        $failed = 0;

        $this->output->progressStart($payments->count());

        foreach ($payments as $payment) {
            try {
                $response = Bkash::payment()->query($payment->payment_id);
                BkashPayment::record($response, $payment->account);

                $statusChanged = $response->transactionStatus() !== $payment->transaction_status;
                $statusChanged ? $updated++ : $unchanged++;
            } catch (\Throwable $e) {
                $failed++;
                $this->newLine();
                $this->components->twoColumnDetail(
                    "Failed [{$payment->payment_id}]",
                    '<fg=red;options=bold>' . mb_substr($e->getMessage(), 0, 80) . '</>'
                );
            }

            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        $this->components->twoColumnDetail('Payments checked', (string) $payments->count());
        $this->components->twoColumnDetail('Status updated', '<fg=green;options=bold>' . $updated . '</>');
        $this->components->twoColumnDetail('Unchanged', (string) $unchanged);

        if ($failed > 0) {
            $this->components->twoColumnDetail('Failed', '<fg=red;options=bold>' . $failed . '</>');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
