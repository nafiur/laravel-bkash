<?php

namespace Nafiur\Bkash\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\DTOs\RefundResponse;
use Nafiur\Bkash\Exceptions\BkashRefundException;

class RefundService
{
    /**
     * bKash rejects duplicate refunds within a 10-minute window,
     * so identical requests are blocked locally before hitting the API.
     */
    public const DUPLICATE_WINDOW_MINUTES = 10;

    public function __construct(
        protected BkashHttpClient $client,
        protected array $config = [],
    ) {}

    public function refund(array $data): RefundResponse
    {
        $payload = [
            'paymentId' => $data['payment_id'] ?? $data['paymentId'] ?? $data['paymentID'] ?? '',
            'trxId' => $data['trx_id'] ?? $data['trxId'] ?? $data['trxID'] ?? '',
            'refundAmount' => (string) ($data['refund_amount'] ?? $data['refundAmount'] ?? $data['amount'] ?? ''),
            'sku' => $data['sku'] ?? '',
            'reason' => $data['reason'] ?? '',
        ];

        foreach (['paymentId', 'trxId', 'refundAmount', 'sku', 'reason'] as $field) {
            if ($payload[$field] === '') {
                throw new BkashRefundException("Refund field [{$field}] is required.", 0, 'VALIDATION', $payload);
            }
        }

        $this->guardDuplicate($payload);

        $response = $this->client->post('refund.create', $payload, BkashRefundException::class);
        $refund = RefundResponse::fromArray($response);

        $this->rememberDuplicate($payload);

        return $refund;
    }

    public function status(string $paymentId, string $trxId): RefundResponse
    {
        $response = $this->client->post('refund.status', [
            'paymentId' => $paymentId,
            'trxId' => $trxId,
        ], BkashRefundException::class);

        return RefundResponse::fromArray($response);
    }

    /**
     * Check a refund against bKash's eligibility rules before sending it:
     * only Completed payments, positive amounts within the refundable
     * limit, at most 10 partial refunds, and within 60 days of execution.
     *
     * @param  PaymentResponse  $payment  Payment state (e.g. from query()).
     * @param  string|float  $amount  Proposed refund amount.
     * @param  RefundResponse|null  $refundStatus  Prior refund history (from status()).
     * @return array{eligible: bool, reasons: string[]}
     */
    public function eligibility($payment, string|float $amount, $refundStatus = null): array
    {
        $reasons = [];

        if (! $payment->isCompleted()) {
            $reasons[] = 'The payment is not in Completed state.';
        }

        $raw = $payment->toArray();
        $amount = (float) $amount;
        $maxRefundable = (float) ($raw['maxRefundableAmount'] ?? $raw['amount'] ?? 0);

        if ($amount <= 0) {
            $reasons[] = 'The refund amount must be positive.';
        } elseif ($maxRefundable > 0 && $amount > $maxRefundable) {
            $reasons[] = "The amount ({$amount}) exceeds the maximum refundable amount ({$maxRefundable}).";
        }

        // Refunds must be issued within 60 days of the payment.
        if (! empty($raw['paymentExecuteTime'])) {
            try {
                if (Carbon::parse($raw['paymentExecuteTime'])->diffInDays(now()) > 60) {
                    $reasons[] = 'The payment was executed more than 60 days ago.';
                }
            } catch (\Throwable) {
                // Unparseable timestamp: leave the check to bKash itself.
            }
        }

        if ($refundStatus !== null) {
            $refunds = $refundStatus->toArray()['refundTransactions'] ?? [];

            if (count($refunds) >= 10) {
                $reasons[] = 'The payment already has the maximum of 10 partial refunds.';
            }
        }

        return [
            'eligible' => $reasons === [],
            'reasons' => $reasons,
        ];
    }

    protected function guardDuplicate(array $payload): void
    {
        if (Cache::store($this->cacheStore())->has($this->duplicateKey($payload))) {
            throw new BkashRefundException(
                'Duplicate refund blocked: an identical refund was already sent within the last '
                    .self::DUPLICATE_WINDOW_MINUTES.' minutes.',
                429,
                'DUPLICATE_REFUND',
                $payload
            );
        }
    }

    protected function rememberDuplicate(array $payload): void
    {
        Cache::store($this->cacheStore())->put(
            $this->duplicateKey($payload),
            true,
            now()->addMinutes(self::DUPLICATE_WINDOW_MINUTES)
        );
    }

    protected function duplicateKey(array $payload): string
    {
        return 'bkash_refund_guard_'.hash('sha256', implode('|', [
            $payload['paymentId'],
            $payload['trxId'],
            $payload['refundAmount'],
            $payload['sku'],
        ]));
    }

    protected function cacheStore(): ?string
    {
        return $this->config['cache']['store'] ?? null;
    }
}
