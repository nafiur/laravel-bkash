<?php

namespace Nafiur\Bkash\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Nafiur\Bkash\DTOs\AgreementResponse;

/**
 * Persisted record of a bKash agreement (recurring payment mandate).
 *
 * @property string|null $agreement_status
 * @property string|null $agreement_id
 * @property CarbonInterface|null $executed_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder latest()
 * @method static self updateOrCreate(array $attributes, array $values = [])
 */
class BkashAgreement extends Model
{
    protected $table = 'bkash_agreements';

    protected $fillable = [
        'account',
        'agreement_id',
        'payment_id',
        'agreement_status',
        'payer_account',
        'payer_reference',
        'executed_at',
        'raw',
    ];

    protected $casts = [
        'executed_at' => 'datetime',
        'raw' => 'array',
    ];

    /**
     * Create or update the record for an agreement response.
     */
    public static function record(AgreementResponse $agreement, ?string $account = null): self
    {
        $raw = $agreement->toArray();
        $agreementId = $agreement->agreementId() ?? $agreement->paymentId();

        if (! $agreementId) {
            throw new \InvalidArgumentException('Agreement response carries no agreementId or paymentId.');
        }

        $executedAt = $agreement->agreementExecuteTime()
            ? Carbon::parse($agreement->agreementExecuteTime())
            : null;

        return static::updateOrCreate(
            ['agreement_id' => (string) $agreementId],
            [
                'account' => $account,
                'payment_id' => $agreement->paymentId(),
                'agreement_status' => $agreement->agreementStatus(),
                'payer_account' => $agreement->payerAccount(),
                'payer_reference' => $agreement->payerReference(),
                'executed_at' => $executedAt,
                'raw' => $raw,
            ]
        );
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->agreement_status) === 'completed';
    }
}
