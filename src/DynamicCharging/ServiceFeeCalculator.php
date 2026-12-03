<?php

namespace Nafiur\Bkash\DynamicCharging;

class ServiceFeeCalculator
{
    /**
     * Calculate the service fee for a base amount under a rule,
     * and split it customer/merchant per customerShare.
     */
    public static function calculate(float|string $amount, FeeRule $rule): FeeBreakdown
    {
        $base = max(0.0, (float) $amount);

        $fee = match ($rule->model) {
            FeeModel::Fixed => $rule->fee,
            FeeModel::Percentage => round($base * $rule->percentage / 100, 2),
            FeeModel::Slab => self::slabFee($base, $rule->slabs),
        };

        // Bounds.
        if ($rule->minFee !== null) {
            $fee = max($fee, $rule->minFee);
        }
        if ($rule->maxFee !== null) {
            $fee = min($fee, $rule->maxFee);
        }
        $fee = round(max(0.0, $fee), 2);

        $share = min(1.0, max(0.0, $rule->customerShare));
        $customerFee = round($fee * $share, 2);
        $merchantFee = round($fee - $customerFee, 2);

        // Customer pays base + their share; merchant receives base - merchantFee.
        $totalCharged = round($base + $customerFee, 2);
        $merchantReceives = round($base - $merchantFee, 2);
        // Beneficiary deposit = settled-to-merchant share of the fee.
        $beneficiaryDeposit = $merchantReceives;

        return new FeeBreakdown(
            baseAmount: $base,
            serviceFee: $fee,
            totalCharged: $totalCharged,
            customerFee: $customerFee,
            merchantFee: $merchantFee,
            merchantReceives: $merchantReceives,
            beneficiaryDeposit: $beneficiaryDeposit,
            model: $rule->model->value,
        );
    }

    /**
     * @param  FeeSlab[]  $slabs
     */
    protected static function slabFee(float $base, array $slabs): float
    {
        // Sort tiers ascending by upper bound; top tier (null) last.
        usort($slabs, fn ($a, $b) => match (true) {
            $a->upTo === null && $b->upTo === null => 0,
            $a->upTo === null => 1,
            $b->upTo === null => -1,
            default => $a->upTo <=> $b->upTo,
        });

        foreach ($slabs as $slab) {
            if ($slab->upTo === null || $base <= $slab->upTo) {
                return round($slab->fixed + $base * $slab->percentage / 100, 2);
            }
        }

        return 0.0;
    }
}
