<?php

namespace Nafiur\Bkash\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Nafiur\Bkash\DTOs\PaymentResponse;

/**
 * Persisted record of a bKash payment.
 *
 * Enable via BKASH_PERSIST_PAYMENTS=true and publish the migrations:
 * php artisan vendor:publish --tag=bkash-migrations
 *
 * @property string|null $transaction_status
 * @property string|null $payment_id
 * @property string|null $trx_id
 * @property string|null $merchant_invoice_number
 * @property string|null $amount
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder latest()
 * @method static self updateOrCreate(array $attributes, array $values = [])
 */
class BkashPayment extends Model
{
    protected $table = 'bkash_payments';

    protected $fillable = [
        'account',
        'payment_id',
        'trx_id',
        'agreement_id',
        'amount',
        'currency',
        'intent',
        'merchant_invoice_number',
        'transaction_status',
        'payer_account',
        'payer_reference',
        'raw',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw' => 'array',
    ];

    /**
     * Create or update the record for a payment response.
     */
    public static function record(PaymentResponse $payment, ?string $account = null): self
    {
        $raw = $payment->toArray();

        return static::updateOrCreate(
            ['payment_id' => (string) $payment->paymentId()],
            [
                'account' => $account,
                'trx_id' => $payment->trxId(),
                'agreement_id' => $raw['agreementId'] ?? $raw['agreementID'] ?? null,
                'amount' => $payment->amount(),
                'currency' => $raw['currency'] ?? null,
                'intent' => $raw['intent'] ?? null,
                'merchant_invoice_number' => $payment->merchantInvoiceNumber(),
                'transaction_status' => $payment->transactionStatus(),
                'payer_account' => $raw['payerAccount'] ?? $raw['customerMsisdn'] ?? null,
                'payer_reference' => $raw['payerReference'] ?? null,
                'raw' => $raw,
            ]
        );
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->transaction_status) === 'completed';
    }
}
