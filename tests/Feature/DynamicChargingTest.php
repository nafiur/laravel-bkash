<?php

use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\DynamicCharging\FeeModel;
use Nafiur\Bkash\DynamicCharging\FeeRule;
use Nafiur\Bkash\DynamicCharging\FeeSlab;
use Nafiur\Bkash\DynamicCharging\MerchantAssociationInfo;

it('encodes merchantAssociationInfo TLV', function () {
    expect(MerchantAssociationInfo::encode(['MI' => 'MID54', 'RF' => '123456789']))
        ->toBe('MI05MID54RF09123456789');
    expect(MerchantAssociationInfo::encode(['MW' => '01770618567']))->toBe('MW1101770618567');
});

it('rejects unsupported tlv tags and dangerous values', function () {
    expect(fn () => MerchantAssociationInfo::encode(['XX' => 'y']))->toThrow(InvalidArgumentException::class);
    expect(fn () => MerchantAssociationInfo::encode(['MI' => 'a<b']))->toThrow(InvalidArgumentException::class);
});

it('computes fixed service fee', function () {
    $m = new BkashManager(config('bkash'));
    $r = $m->dynamicCharging()->quote(100, new FeeRule(model: FeeModel::Fixed, fee: 10));

    expect($r->serviceFee)->toBe(10.0)
        ->and($r->totalCharged)->toBe(110.0)
        ->and($r->customerFee)->toBe(10.0)
        ->and($r->merchantFee)->toBe(0.0)
        ->and($r->merchantReceives)->toBe(100.0);
});

it('computes percentage service fee with merchant split', function () {
    $m = new BkashManager(config('bkash'));
    $r = $m->dynamicCharging()->quote(200, new FeeRule(model: FeeModel::Percentage, percentage: 5, customerShare: 0.5));

    expect($r->serviceFee)->toBe(10.0)          // 5% of 200
        ->and($r->customerFee)->toBe(5.0)      // customer share
        ->and($r->merchantFee)->toBe(5.0)      // merchant-borne
        ->and($r->totalCharged)->toBe(205.0)
        ->and($r->merchantReceives)->toBe(195.0);
});

it('computes slab-based service fee', function () {
    $m = new BkashManager(config('bkash'));
    $rule = new FeeRule(model: FeeModel::Slab, slabs: [
        new FeeSlab(upTo: 100, fixed: 5, percentage: 0),
        new FeeSlab(upTo: 1000, fixed: 0, percentage: 2),
        new FeeSlab(upTo: null, fixed: 50, percentage: 0),
    ]);

    expect($m->dynamicCharging()->quote(50, $rule)->serviceFee)->toBe(5.0)   // first slab
        ->and($m->dynamicCharging()->quote(500, $rule)->serviceFee)->toBe(10.0) // 2% slab
        ->and($m->dynamicCharging()->quote(5000, $rule)->serviceFee)->toBe(50.0); // top slab
});

it('applies min/max fee bounds', function () {
    $m = new BkashManager(config('bkash'));
    $rule = new FeeRule(model: FeeModel::Percentage, percentage: 1, minFee: 10, maxFee: 100);

    expect($m->dynamicCharging()->quote(10, $rule)->serviceFee)->toBe(10.0)   // raised to min
        ->and($m->dynamicCharging()->quote(100000, $rule)->serviceFee)->toBe(100.0); // capped at max
});

it('creates a dynamic-charged payment with total + aggregator fields', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    $m = new BkashManager(config('bkash'));

    [$payment, $breakdown] = $m->dynamicCharging()->create(
        ['amount' => 100, 'invoice' => 'INV-1', 'sub_merchant_name' => 'ShopX',
            'merchantAssociationInfo' => ['MI' => 'MID54', 'RF' => '123456789']],
        new FeeRule(model: FeeModel::Fixed, fee: 10)
    );

    expect($payment->paymentId())->toBe('TR001')
        ->and($breakdown->totalCharged)->toBe(110.0);

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/payment/create')) {
            return false;
        }
        $d = $request->data();

        return ($d['amount'] ?? null) === '110.00'
            && ($d['subMerchantName'] ?? null) === 'ShopX'
            && ($d['merchantAssociationInfo'] ?? null) === 'MI05MID54RF09123456789';
    });
});
