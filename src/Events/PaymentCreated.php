<?php

namespace Nafiur\Bkash\Events;

use Nafiur\Bkash\DTOs\PaymentResponse;

class PaymentCreated
{
    public function __construct(public readonly PaymentResponse $payment) {}
}
