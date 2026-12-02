<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Models\BkashPayment;

/**
 * Compares stored payment records against the live bKash state
 * (Query Payment) and reports mismatches, optionally as CSV.
 */
class BkashReconcileCommand extends Command
{
    protected $signature = 'bkash:reconcile
        {--days=7 : Reconcile payments touched within this many days}
        {--limit=500 : Maximum number of payments to check}
        {--export= : Write the report to a CSV file}
        {--account= : Reconcile payments of a specific account}';

    protected $description = 'Compare stored bKash payments with the live API state and report mismatches';

    public function handle(): int
    {
        if (! config('bkash.features.persist_payments', false)) {
            $this->components->warn('Payment persistence is disabled (BKASH_PERSIST_PAYMENTS). Reconciliation needs stored payments.');

            return self::SUCCESS;
        }

        $days = max(1, (int) $this->option('days'));
        $limit = max(1, (int) $this->option('limit'));

        $query = BkashPayment::query()
            ->whereNotNull('trx_id')
            ->where('updated_at', '>=', now()->subDays($days))
            ->orderBy('id');

        if ($account = (string) $this->option('account')) {
            $query->where('account', $account);
        }

        $payments = $query->limit($limit)->get();

        if ($payments->isEmpty()) {
            $this->components->info('No stored payments to reconcile.');

            return self::SUCCESS;
        }

        $mismatches = [];
        $checked = 0;
        $failed = 0;

        $this->output->progressStart($payments->count());

        foreach ($payments as $payment) {
            $checked++;

            try {
                $remote = Bkash::payment()->query($payment->payment_id);
                $remoteRaw = $remote->toArray();

                $issues = [];

                if ($remote->transactionStatus() !== $payment->transaction_status) {
                    $issues[] = "status: stored [{$payment->transaction_status}] vs bKash [{$remote->transactionStatus()}]";
                }

                if ($remote->trxId() !== $payment->trx_id) {
                    $issues[] = "trxId: stored [{$payment->trx_id}] vs bKash [{$remote->trxId()}]";
                }

                $remoteAmount = (string) ($remoteRaw['amount'] ?? '');
                if ($remoteAmount !== '' && (float) $remoteAmount !== (float) $payment->amount) {
                    $issues[] = "amount: stored [{$payment->amount}] vs bKash [{$remoteAmount}]";
                }

                if ($issues !== []) {
                    $mismatches[] = [
                        'payment_id' => $payment->payment_id,
                        'account' => (string) $payment->account,
                        'issues' => implode('; ', $issues),
                        'stored_status' => (string) $payment->transaction_status,
                        'remote_status' => (string) $remote->transactionStatus(),
                    ];
                }
            } catch (\Throwable $e) {
                $failed++;
                $mismatches[] = [
                    'payment_id' => $payment->payment_id,
                    'account' => (string) $payment->account,
                    'issues' => 'query failed: '.mb_substr($e->getMessage(), 0, 100),
                    'stored_status' => (string) $payment->transaction_status,
                    'remote_status' => 'unknown',
                ];
            }

            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        $this->components->twoColumnDetail('Payments checked', (string) $checked);
        $this->components->twoColumnDetail('Mismatches', '<fg='.($mismatches ? 'red' : 'green').';options=bold>'.count($mismatches).'</>');

        if ($mismatches !== []) {
            $this->table(
                ['Payment', 'Account', 'Issue'],
                array_map(fn ($m) => [$m['payment_id'], $m['account'], $m['issues']], $mismatches)
            );
        }

        if ($export = (string) $this->option('export')) {
            $this->exportCsv($export, $checked, $mismatches);
            $this->components->info("CSV report written to [{$export}].");
        }

        return $mismatches === [] && $failed === 0
            ? self::SUCCESS
            : self::FAILURE;
    }

    protected function exportCsv(string $path, int $checked, array $mismatches): void
    {
        $handle = fopen($path, 'w');

        fputcsv($handle, ['payment_id', 'account', 'stored_status', 'remote_status', 'issues']);

        foreach ($mismatches as $m) {
            fputcsv($handle, [$m['payment_id'], $m['account'], $m['stored_status'], $m['remote_status'], $m['issues']]);
        }

        fclose($handle);
    }
}
