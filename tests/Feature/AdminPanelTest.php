<?php

use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\DTOs\RefundResponse;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Models\BkashPayment;
use Nafiur\Bkash\Models\BkashRefund;

it('404s the admin panel when disabled', function () {
    $this->get('/bkash/admin')->assertNotFound();
});

it('shows the dashboard with stats when enabled', function () {
    config(['bkash.admin.enabled' => true]);
    config(['bkash.features.persist_payments' => true]);

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'transactionStatus' => 'Completed',
        'amount' => '100',
    ]), 'default');

    $this->get('/bkash/admin')
        ->assertOk()
        ->assertSee('bKash Dashboard')
        ->assertSee('TR001');
});

it('lists payments on the payments page', function () {
    config(['bkash.admin.enabled' => true]);
    config(['bkash.features.persist_payments' => true]);

    BkashPayment::record(PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'transactionStatus' => 'Completed',
        'amount' => '100',
    ]), 'default');

    $this->get('/bkash/admin/payments')
        ->assertOk()
        ->assertSee('TR001');
});

it('lists refunds on the refunds page', function () {
    config(['bkash.admin.enabled' => true]);
    config(['bkash.features.persist_payments' => true]);

    BkashRefund::record(RefundResponse::fromArray([
        'refundTrxId' => 'REF001',
        'originalTrxId' => 'TRX9',
        'transactionStatus' => 'Completed',
        'amount' => '50',
    ]), 'TR001', 'SKU-1', 'Damaged item');

    $this->get('/bkash/admin/refunds')
        ->assertOk()
        ->assertSee('REF001')
        ->assertSee('Issue Refund');
});

it('submits a refund from the admin panel', function () {
    config(['bkash.admin.enabled' => true]);
    Bkash::fake();

    $this->post('/bkash/admin/refunds', [
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => '50',
        'sku' => 'SKU-1',
        'reason' => 'Customer request',
    ])->assertRedirect('/bkash/admin/refunds')
        ->assertSessionHas('bkash_success');
});

it('shows configuration health without exposing secrets', function () {
    config(['bkash.admin.enabled' => true]);
    config(['bkash.accounts.default.app_secret' => 'super-secret-value']);

    $this->get('/bkash/admin/health')
        ->assertOk()
        ->assertSee('Configuration & Health')
        ->assertDontSee('super-secret-value');
});
