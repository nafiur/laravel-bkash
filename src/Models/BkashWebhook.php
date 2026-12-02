<?php

namespace Nafiur\Bkash\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Persisted record of a verified incoming bKash webhook (SNS message).
 * Stored after signature verification — only trusted messages appear here.
 *
 * @property string|null $type
 * @property string|null $transaction_status
 * @property string|null $payment_id
 *
 * @method static \Illuminate\Database\Eloquent\Builder latest()
 * @method static self updateOrCreate(array $attributes, array $values = [])
 */
class BkashWebhook extends Model
{
    protected $table = 'bkash_webhooks';

    protected $fillable = [
        'message_id',
        'type',
        'topic_arn',
        'payment_id',
        'trx_id',
        'transaction_status',
        'message',
        'envelope',
    ];

    protected $casts = [
        'message' => 'array',
        'envelope' => 'array',
    ];

    /**
     * Create or update the record for a verified webhook notification.
     */
    public static function record(array $message, array $envelope, ?string $type = null): self
    {
        return static::updateOrCreate(
            ['message_id' => (string) ($envelope['MessageId'] ?? '')],
            [
                'type' => $type ?? (string) ($envelope['Type'] ?? 'Notification'),
                'topic_arn' => $envelope['TopicArn'] ?? null,
                'payment_id' => $message['paymentId'] ?? null,
                'trx_id' => $message['trxId'] ?? null,
                'transaction_status' => $message['transactionStatus'] ?? null,
                'message' => $message,
                'envelope' => $envelope,
            ]
        );
    }
}
