<?php

namespace Nafiur\Bkash\Facades;

use Illuminate\Support\Facades\Facade;
use Nafiur\Bkash\Testing\BkashFake;

/**
 * @method static \Nafiur\Bkash\BkashManager account(string $account)
 * @method static \Nafiur\Bkash\BkashManager version(?string $version)
 * @method static \Nafiur\Bkash\BkashManager extend(string $name, \Nafiur\Bkash\Client\VersionProfile|string $profile)
 * @method static \Nafiur\Bkash\Services\PaymentService payment()
 * @method static \Nafiur\Bkash\Services\AgreementService agreement()
 * @method static \Nafiur\Bkash\Services\RefundService refund()
 * @method static \Nafiur\Bkash\Services\PaymentLinkService paymentLink()
 * @method static \Nafiur\Bkash\Services\DynamicChargingService dynamicCharging()
 * @method static \Nafiur\Bkash\Services\RecurringPaymentService recurring()
 */
class Bkash extends Facade
{
    /**
     * Swap the manager with a fake for testing. Real services keep
     * running (validation, guards, events); the HTTP transport is
     * replaced with canned responses.
     *
     *     $fake = Bkash::fake();
     *     Bkash::payment()->create([...]);
     *     $fake->assertCalled('payment.create');
     */
    public static function fake(): BkashFake
    {
        return tap(new BkashFake(config('bkash', [])), function (BkashFake $fake) {
            static::swap($fake);
        });
    }

    protected static function getFacadeAccessor(): string
    {
        return 'bkash';
    }
}
