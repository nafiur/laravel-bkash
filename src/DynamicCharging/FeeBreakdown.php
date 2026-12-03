<?php

namespace Nafiur\Bkash\DynamicCharging;

/**
 * Computed service-fee breakdown for a payment amount.
 */
readonly class FeeBreakdown
{
    public function __construct(
        public float $baseAmount,     // customer's product amount
        public float $serviceFee,     // computed fee
        public float $totalCharged,   // base + customer-share of fee
        public float $customerFee,    // portion charged to customer
        public float $merchantFee,    // portion borne by merchant
        public float $merchantReceives, // base + merchantFee - merchant... = base - merchantFee
        public float $beneficiaryDeposit, // merchant share settled to merchant
        public string $model,
    ) {}

    public function toArray(): array
    {
        return [
            'base_amount' => $this->baseAmount,
            'service_fee' => $this->serviceFee,
            'total_charged' => $this->totalCharged,
            'customer_fee' => $this->customerFee,
            'merchant_fee' => $this->merchantFee,
            'merchant_receives' => $this->merchantReceives,
            'beneficiary_deposit' => $this->beneficiaryDeposit,
            'model' => $this->model,
        ];
    }
}
