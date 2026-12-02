<?php

namespace Nafiur\Bkash\Events;

use Nafiur\Bkash\DTOs\PaymentResponse;

class PaymentExecuted
{
    public function __construct(public readonly PaymentResponse $payment) {}
}
