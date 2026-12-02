<?php

namespace Nafiur\Bkash\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Nafiur\Bkash\BkashManager account(string $account)
 * @method static \Nafiur\Bkash\BkashManager version(?string $version)
 * @method static \Nafiur\Bkash\BkashManager extend(string $name, \Nafiur\Bkash\Client\VersionProfile|string $profile)
 * @method static \Nafiur\Bkash\Services\PaymentService payment()
 * @method static \Nafiur\Bkash\Services\AgreementService agreement()
 * @method static \Nafiur\Bkash\Services\RefundService refund()
 */
class Bkash extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bkash';
    }
}
