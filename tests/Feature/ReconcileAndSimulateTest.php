<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Events\WebhookFailed;
use Nafiur\Bkash\Events\WebhookReceived;
use Nafiur\Bkash\Models\BkashPayment;

it('warns and succeeds when persistence is disabled', function () {
    $this->artisan('bkash:reconcile')->assertSuccessful();
});

it('reports no mismatches when stored state matches bKash', function () {
    config(['bkash.features.persist_payments' => true]);

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'transactionStatus' => 'Completed',
        'amount' => '100',
    ]), 'default');

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    $this->artisan('bkash:reconcile')->assertSuccessful();
});

it('reports a mismatch and exports csv when state differs', function () {
    config(['bkash.features.persist_payments' => true]);

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'transactionStatus' => 'Initiated',
        'amount' => '100',
    ]), 'default');

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    $csv = sys_get_temp_dir().'/bkash-reconcile-test.csv';

    $this->artisan('bkash:reconcile', ['--export' => $csv])->assertFailed();

    $content = file_get_contents($csv);
    expect($content)->toContain('TR001')
        ->and($content)->toContain('Initiated');

    unlink($csv);
});

it('dispatches WebhookFailed when a notification is rejected', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookFailed::class]);

    Http::fake([
        '*amazonaws.com*cert.pem' => Http::response(
            file_get_contents(__DIR__.'/../fixtures/webhook-test-cert.pem')
        ),
    ]);

    // Sign, then tamper: signature verification must fail.
    $envelope = signedEnvelope();
    $envelope['Message'] = json_encode(['paymentId' => 'HACKED']);

    $this->postJson('/bkash/webhook', $envelope)->assertUnauthorized();

    Event::assertDispatched(WebhookFailed::class);
});

it('dispatches a sample webhook via bkash:webhook-simulate', function () {
    Event::fake([WebhookReceived::class]);

    $this->artisan('bkash:webhook-simulate', ['--trxId' => 'TRXSIM'])->assertSuccessful();

    Event::assertDispatched(WebhookReceived::class,
        fn ($event) => $event->message['trxId'] === 'TRXSIM');
});
