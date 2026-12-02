<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\DTOs\AgreementResponse;
use Nafiur\Bkash\DTOs\RefundResponse;
use Nafiur\Bkash\Events\WebhookReceived;
use Nafiur\Bkash\Models\BkashAgreement;
use Nafiur\Bkash\Models\BkashRefund;
use Nafiur\Bkash\Models\BkashWebhook;

it('records a refund response and upserts on change', function () {
    config(['bkash.features.persist_payments' => true]);

    $refund = RefundResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'refundTrxId' => 'RFX1',
        'refundAmount' => '50',
        'refundTransactionStatus' => 'Completed',
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ]);

    BkashRefund::record($refund, 'default');

    expect(BkashRefund::count())->toBe(1)
        ->and(BkashRefund::first()->isCompleted())->toBeTrue()
        ->and(BkashRefund::first()->amount)->toBe('50.00');

    // Second refund of the same payment lands as a second row.
    $partial = RefundResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'refundTrxId' => 'RFX2',
        'refundAmount' => '20',
        'refundTransactionStatus' => 'Completed',
    ]);

    BkashRefund::record($partial, 'default');

    expect(BkashRefund::count())->toBe(2);
});

it('persists refunds from the refund service when enabled', function () {
    config(['bkash.features.persist_payments' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*refund/payment/transaction' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'trxId' => 'TRX9',
            'refundTrxId' => 'RFX1',
            'refundAmount' => '50',
            'refundTransactionStatus' => 'Completed',
        ]),
    ]);

    (new BkashManager(config('bkash')))->refund()->refund([
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => 50,
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ]);

    expect(BkashRefund::where('refund_trx_id', 'RFX1')->exists())->toBeTrue();
});

it('does not persist refunds when the feature is disabled', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*refund/payment/transaction' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'refundTrxId' => 'RFX1',
            'refundAmount' => '50',
            'refundTransactionStatus' => 'Completed',
        ]),
    ]);

    (new BkashManager(config('bkash')))->refund()->refund([
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => 50,
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ]);

    expect(BkashRefund::count())->toBe(0);
});

it('records an executed agreement and upserts on change', function () {
    $executed = AgreementResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TRAG1',
        'agreementId' => 'AGM1',
        'agreementStatus' => 'Completed',
        'agreementExecuteTime' => '2026-12-02T10:00:00 GMT+0600',
        'payerAccount' => '01700000000',
        'payerReference' => '01700000000',
    ]);

    BkashAgreement::record($executed, 'default');

    expect(BkashAgreement::count())->toBe(1)
        ->and(BkashAgreement::first()->isCompleted())->toBeTrue()
        ->and(BkashAgreement::first()->executed_at)->not->toBeNull();

    // Cancelled later: same agreement row updated, not duplicated.
    $cancelled = AgreementResponse::fromArray([
        'statusCode' => '0000',
        'agreementId' => 'AGM1',
        'agreementStatus' => 'Cancelled',
    ]);

    BkashAgreement::record($cancelled, 'default');

    expect(BkashAgreement::count())->toBe(1)
        ->and(BkashAgreement::first()->agreement_status)->toBe('Cancelled');
});

it('records verified webhooks when persistence is enabled', function () {
    config([
        'bkash.webhooks.enabled' => true,
        'bkash.features.persist_payments' => true,
    ]);
    Event::fake([WebhookReceived::class]);

    Http::fake([
        '*amazonaws.com*cert.pem' => Http::response(
            file_get_contents(__DIR__.'/../fixtures/webhook-test-cert.pem')
        ),
    ]);

    $this->postJson('/bkash/webhook', signedEnvelope(['MessageId' => 'msg-persist']))
        ->assertNoContent();

    expect(BkashWebhook::where('message_id', 'msg-persist')->exists())->toBeTrue()
        ->and(BkashWebhook::first()->trx_id)->toBe('TRX9')
        ->and(BkashWebhook::first()->type)->toBe('Notification');
});

it('does not record webhooks when persistence is disabled', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookReceived::class]);

    Http::fake([
        '*amazonaws.com*cert.pem' => Http::response(
            file_get_contents(__DIR__.'/../fixtures/webhook-test-cert.pem')
        ),
    ]);

    $this->postJson('/bkash/webhook', signedEnvelope(['MessageId' => 'msg-nopersist']))
        ->assertNoContent();

    expect(BkashWebhook::count())->toBe(0);
});
