<?php

namespace Nafiur\Bkash\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Nafiur\Bkash\DTOs\RefundResponse;

/**
 * Persisted record of a bKash refund.
 *
 * @property string|null $transaction_status
 * @property string|null $payment_id
 * @property string|null $amount
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder latest()
 * @method static self updateOrCreate(array $attributes, array $values = [])
 */
class BkashRefund extends Model
{
    protected $table = 'bkash_refunds';

    protected $fillable = [
        'account',
        'refund_trx_id',
        'payment_id',
        'trx_id',
        'amount',
        'currency',
        'transaction_status',
        'sku',
        'reason',
        'raw',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw' => 'array',
    ];

    /**
     * Create or update the record for a refund response.
     */
    public static function record(RefundResponse $refund, ?string $account = null): self
    {
        $raw = $refund->toArray();

        return static::updateOrCreate(
            [
                'payment_id' => (string) ($raw['paymentId'] ?? $raw['paymentID'] ?? ''),
                'refund_trx_id' => (string) $refund->refundTrxId(),
            ],
            [
                'account' => $account,
                'trx_id' => $refund->originalTrxId() ?? ($raw['trxId'] ?? null),
                'amount' => $raw['refundAmount'] ?? $raw['amount'] ?? null,
                'currency' => $raw['currency'] ?? null,
                'transaction_status' => $refund->transactionStatus(),
                'sku' => $raw['sku'] ?? null,
                'reason' => $raw['reason'] ?? null,
                'raw' => $raw,
            ]
        );
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->transaction_status) === 'completed';
    }
}
