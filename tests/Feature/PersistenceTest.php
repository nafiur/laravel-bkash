<?php

use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Models\BkashPayment;

it('records a payment response and upserts on change', function () {
    $payment = PaymentResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'transactionStatus' => 'Initiated',
        'amount' => '100',
        'currency' => 'BDT',
        'intent' => 'sale',
        'merchantInvoiceNumber' => 'INV-1',
        'payerReference' => '01700000000',
    ]);

    BkashPayment::record($payment, 'default');

    expect(BkashPayment::count())->toBe(1)
        ->and(BkashPayment::first()->transaction_status)->toBe('Initiated');

    // Executed: the same payment now carries the final state.
    $executed = PaymentResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'transactionStatus' => 'Completed',
        'amount' => '100',
        'currency' => 'BDT',
        'intent' => 'sale',
        'merchantInvoiceNumber' => 'INV-1',
    ]);

    BkashPayment::record($executed, 'default');

    expect(BkashPayment::count())->toBe(1)
        ->and(BkashPayment::first()->trx_id)->toBe('TRX9')
        ->and(BkashPayment::first()->isCompleted())->toBeTrue();
});

it('persists the payment from the callback when enabled', function () {
    config(['bkash.features.persist_payments' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(completedPayment()),
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=success')->assertRedirect('/');

    expect(BkashPayment::where('payment_id', 'TR001')->exists())->toBeTrue()
        ->and(BkashPayment::first()->isCompleted())->toBeTrue();
});

it('does not persist when the feature is disabled', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(completedPayment()),
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=success')->assertRedirect('/');

    expect(BkashPayment::count())->toBe(0);
});

it('syncs unresolved payments via bkash:sync-payments', function () {
    config(['bkash.features.persist_payments' => true]);

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'transactionStatus' => 'Initiated',
        'amount' => '100',
    ]), 'default');

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR002',
        'transactionStatus' => 'Completed',
        'amount' => '50',
    ]), 'default');

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*query/payment' => Http::sequence([
            Http::response(completedPayment()),
        ]),
    ]);

    $this->artisan('bkash:sync-payments')->assertSuccessful();

    // Only the unresolved payment was queried and updated.
    expect(BkashPayment::where('payment_id', 'TR001')->first()->isCompleted())->toBeTrue()
        ->and(BkashPayment::where('payment_id', 'TR002')->first()->transaction_status)->toBe('Completed');

    Http::assertSent(fn ($request) => Str_contains($request->url(), '/query/payment')
        && ($request->data()['paymentId'] ?? null) === 'TR001');
});
