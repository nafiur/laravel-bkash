<?php

namespace Nafiur\Bkash\DynamicCharging;

/**
 * One slab tier for slab-based fees.
 *
 * @param  float|null  $upTo  Upper bound (inclusive) of the tier; null = top tier.
 * @param  float  $fixed  Flat fee in this tier.
 * @param  float  $percentage  Percentage fee in this tier.
 */
readonly class FeeSlab
{
    public function __construct(
        public ?float $upTo,
        public float $fixed = 0.0,
        public float $percentage = 0.0,
    ) {}
}
