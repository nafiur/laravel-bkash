<?php

namespace Nafiur\Bkash\Services;

use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\DynamicCharging\FeeBreakdown;
use Nafiur\Bkash\DynamicCharging\FeeRule;
use Nafiur\Bkash\DynamicCharging\MerchantAssociationInfo;
use Nafiur\Bkash\DynamicCharging\ServiceFeeCalculator;

/**
 * Dynamic Charging — collect service fees during checkout.
 *
 * bKash has NO separate Dynamic Charging endpoint; fees ride on
 * `payment/create`. This service computes the service fee (fixed /
 * percentage / slab), applies the total, and forwards
 * `subMerchantName` + `merchantAssociationInfo` (aggregators).
 *
 * NOTE: actual fee settlement on bKash's side (who is credited,
 * beneficiary fee deposits) depends on your merchant agreement with
 * bKash. `FeeBreakdown` tells you what to charge / what you receive.
 */
class DynamicChargingService
{
    public function __construct(protected PaymentService $payments) {}

    /**
     * Compute the fee breakdown without creating anything.
     */
    public function quote(float|string $amount, FeeRule $rule): FeeBreakdown
    {
        return ServiceFeeCalculator::calculate($amount, $rule);
    }

    /**
     * Create a payment applying a service-fee rule. The customer pays
     * base + their share; `bkash_*` fields are passed through.
     *
     * @param  array  $data  payment fields (amount, invoice, ...) +
     *                       optional `sub_merchant_name`, `merchant_association_info`,
     *                       or `merchantAssociationInfo` TLV array (`['MI'=>..., 'MW'=>..., 'RF'=>...]`).
     * @return array{0: PaymentResponse, 1: FeeBreakdown}
     */
    public function create(array $data, ?FeeRule $rule = null): array
    {
        $baseAmount = (float) ($data['amount'] ?? 0);
        $breakdown = $rule !== null
            ? ServiceFeeCalculator::calculate($baseAmount, $rule)
            : ServiceFeeCalculator::calculate($baseAmount, new FeeRule);

        $payload = $data;
        // Charge the computed total (base + customer share of fee).
        $payload['amount'] = number_format($breakdown->totalCharged, 2, '.', '');

        // Aggregator fields (forwarded by PaymentService).
        if (isset($data['sub_merchant_name'])) {
            $payload['subMerchantName'] = $data['sub_merchant_name'];
        }
        if (isset($data['subMerchantName'])) {
            $payload['subMerchantName'] = $data['subMerchantName'];
        }

        if (isset($data['merchantAssociationInfo'])) {
            // Accept a raw TLV string or an array of tag => value.
            $payload['merchantAssociationInfo'] = is_array($data['merchantAssociationInfo'])
                ? MerchantAssociationInfo::encode($data['merchantAssociationInfo'])
                : $data['merchantAssociationInfo'];
        }
        if (isset($data['merchant_association_info'])) {
            $payload['merchantAssociationInfo'] = $data['merchant_association_info'];
        }

        return [$this->payments->create($payload), $breakdown];
    }
}
