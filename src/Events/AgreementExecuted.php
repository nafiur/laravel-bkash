<?php

namespace Nafiur\Bkash\Events;

use Nafiur\Bkash\DTOs\AgreementResponse;

class AgreementExecuted
{
    public function __construct(public readonly AgreementResponse $agreement) {}
}
