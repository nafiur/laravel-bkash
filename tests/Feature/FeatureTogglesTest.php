<?php

use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Exceptions\BkashException;
use Nafiur\Bkash\Services\PaymentLinkService;

it('features are enabled by default', function () {
    $m = new BkashManager(config('bkash'));

    expect(fn () => $m->payment())->not->toThrow(BkashException::class);
    expect(fn () => $m->refund())->not->toThrow(BkashException::class);
    expect(fn () => $m->agreement())->not->toThrow(BkashException::class);
    expect(fn () => $m->recurring())->not->toThrow(BkashException::class);
    expect(fn () => $m->dynamicCharging())->not->toThrow(BkashException::class);
    expect(fn () => $m->paymentLink())->not->toThrow(BkashException::class);
});

it('can disable individual features', function (string $feature, string $method) {
    $m = new BkashManager(array_merge(config('bkash'), ['features' => [$feature => false]]));

    expect(fn () => $m->{$method}())->toThrow(BkashException::class, 'disabled');
})->with([
    ['payments', 'payment'],
    ['refunds', 'refund'],
    ['agreements', 'agreement'],
    ['recurring', 'recurring'],
    ['dynamic_charging', 'dynamicCharging'],
]);

it('payment link routes use payment_links.enabled not features', function () {
    // service factory unaffected; route/page flag is bkash.payment_links.enabled
    $m = new BkashManager(array_merge(config('bkash'), ['payment_links' => ['enabled' => false]]));

    expect($m->paymentLink())->toBeInstanceOf(PaymentLinkService::class);
});

it('recurring requires agreements enabled', function () {
    $m = new BkashManager(array_merge(config('bkash'), ['features' => ['agreements' => false]]));

    // recurring feature itself on, but it needs agreement()
    expect(fn () => $m->recurring()->charge(['agreement_id' => 'X', 'amount' => 1, 'invoice' => 'I']))
        ->toThrow(BkashException::class);
});
