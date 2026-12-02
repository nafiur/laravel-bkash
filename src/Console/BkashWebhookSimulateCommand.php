<?php

namespace Nafiur\Bkash\Console;

use Illuminate\Console\Command;
use Nafiur\Bkash\Events\WebhookReceived;

/**
 * Dispatches a sample WebhookReceived payload locally, so listeners
 * can be developed and tested without a real bKash webhook.
 *
 * This bypasses signature verification on purpose: it never touches
 * the webhook route. Real verification is exercised by the package's
 * webhook tests.
 */
class BkashWebhookSimulateCommand extends Command
{
    protected $signature = 'bkash:webhook-simulate
        {--paymentId=TRFAKE0001 : Payment ID in the sample message}
        {--trxId=TRXFAKE0001 : Transaction ID in the sample message}
        {--status=Completed : Transaction status in the sample message}
        {--amount=100 : Amount in the sample message}';

    protected $description = 'Dispatch a sample WebhookReceived event locally (for listener development)';

    public function handle(): int
    {
        $message = [
            'paymentId' => (string) $this->option('paymentId'),
            'trxId' => (string) $this->option('trxId'),
            'transactionStatus' => (string) $this->option('status'),
            'amount' => (string) $this->option('amount'),
            'currency' => 'BDT',
        ];

        event(new WebhookReceived($message, [
            'Type' => 'Notification',
            'MessageId' => 'simulated-'.uniqid(),
            'TopicArn' => 'arn:aws:sns:ap-southeast-1:simulated:bkash',
            'Timestamp' => now()->toIso8601String(),
            'simulated' => true,
        ]));

        $this->components->info('WebhookReceived event dispatched with sample payload:');
        $this->line(json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
