<?php

namespace Nafiur\Bkash\DynamicCharging;

/**
 * Service-fee rule for Dynamic Charging.
 *
 * The customer/beneficiary split (who pays, beneficiary fee deposits)
 * is agreed between merchant and bKash; the package computes the fee,
 * totals, and what the merchant receives so you can apply your model.
 */
readonly class FeeRule
{
    /**
     * @param  FeeModel  $model  fixed | percentage | slab
     * @param  float  $fee  flat fee (fixed model)
     * @param  float  $percentage  percentage fee (percentage model)
     * @param  FeeSlab[]  $slabs  tiers (slab model; sorted by upTo)
     * @param  float|null  $minFee  lower bound on the fee
     * @param  float|null  $maxFee  upper bound on the fee
     * @param  float  $customerShare  fraction of the fee charged to the customer (0..1); rest is merchant-borne
     */
    public function __construct(
        public FeeModel $model = FeeModel::Fixed,
        public float $fee = 0.0,
        public float $percentage = 0.0,
        public array $slabs = [],
        public ?float $minFee = null,
        public ?float $maxFee = null,
        public float $customerShare = 1.0,
    ) {}
}
