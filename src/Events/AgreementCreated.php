<?php

namespace Nafiur\Bkash\Events;

use Nafiur\Bkash\DTOs\AgreementResponse;

class AgreementCreated
{
    public function __construct(public readonly AgreementResponse $agreement) {}
}
