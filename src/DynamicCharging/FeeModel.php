<?php

namespace Nafiur\Bkash\DynamicCharging;

enum FeeModel: string
{
    /** Flat fee per transaction. */
    case Fixed = 'fixed';

    /** Percentage of the base amount. */
    case Percentage = 'percentage';

    /** Tiered ("slab-based") fee — first matching slab wins. */
    case Slab = 'slab';
}
