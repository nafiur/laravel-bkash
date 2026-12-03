<?php

namespace Nafiur\Bkash\Services;

use Nafiur\Bkash\DTOs\PaymentResponse;

/**
 * Recurring Payment on top of a saved Agreement.
 *
 * A customer saves an agreement once (AgreementService::create/execute);
 * then scheduled charges run without re-collecting wallet + OTP.
 *
 * Schedule with Laravel's scheduler in routes/console.php:
 *
 *     Schedule::call(fn () => app(\Nafiur\Bkash\Services\RecurringPaymentService::class)
 *         ->chargeScheduled([
 *             'agreement_id' => $sub->agreement_id,
 *             'amount' => $sub->amount,
 *             'invoice' => 'SUB-'.$sub->id.'-'.now()->format('Ymd'),
 *         ]))->monthly();
 *
 * NOTE: full "no approval at all" recurring depends on your bKash
 * Recurring Payment product setup; API-wise this issues a
 * payment-with-agreement and executes it safely (query fallback).
 */
class RecurringPaymentService
{
    public function __construct(protected AgreementService $agreements) {}

    /**
     * Charge a saved agreement once (no service provisioning needed).
     * Returns a payment in Initiated state + bkashURL; use
     * chargeScheduled() to also execute safely.
     */
    public function charge(array $data): PaymentResponse
    {
        return $this->agreements->charge($this->normalize($data));
    }

    /**
     * Create + execute a scheduled recurring charge with safe recovery.
     */
    public function chargeScheduled(array $data): PaymentResponse
    {
        $payment = $this->agreements->charge($this->normalize($data));

        return $this->agreements->executeChargeSafely((string) $payment->paymentId());
    }

    /**
     * Execute an already-created recurring charge safely.
     */
    public function execute(string $paymentId): PaymentResponse
    {
        return $this->agreements->executeChargeSafely($paymentId);
    }

    protected function normalize(array $data): array
    {
        // Sensible recurring defaults: charge immediately, no re-prompt fields.
        $data['intent'] ??= 'sale';
        $data['currency'] ??= 'BDT';

        return $data;
    }
}
