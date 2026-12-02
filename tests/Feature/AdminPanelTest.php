<?php

use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Models\BkashPayment;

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
