<?php

use Illuminate\Support\Facades\Schema;

it('migrates existing data from theihasan bkash_payments + bkash_refunds', function () {
    // Reset to a state like an app currently running theihasan/laravel-bkash.
    Schema::dropIfExists('bkash_payments');
    Schema::dropIfExists('bkash_refunds');

    Schema::create('bkash_payments', function ($t) {
        $t->id();
        $t->string('payment_id');
        $t->string('trx_id')->nullable();
        $t->string('agreement_id')->nullable();
        $t->string('payer_reference')->nullable();
        $t->string('customer_msisdn')->nullable();
        $t->string('amount')->nullable();
        $t->string('currency')->nullable();
        $t->string('intent')->nullable();
        $t->string('merchant_invoice_number')->nullable();
        $t->string('transaction_status')->nullable();
        $t->timestamps();
    });

    Schema::create('bkash_refunds', function ($t) {
        $t->id();
        $t->string('payment_id');
        $t->string('original_trx_id');
        $t->string('refund_trx_id');
        $t->string('amount')->nullable();
        $t->string('currency')->nullable();
        $t->string('transaction_status')->nullable();
        $t->string('reason')->nullable();
        $t->timestamps();
    });

    DB::table('bkash_payments')->insert([
        'payment_id' => 'TR001', 'trx_id' => 'TRX9', 'amount' => '100', 'currency' => 'BDT',
        'intent' => 'sale', 'merchant_invoice_number' => 'INV-1', 'transaction_status' => 'Completed',
        'payer_reference' => '01700000000', 'customer_msisdn' => '01700000000',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('bkash_refunds')->insert([
        'payment_id' => 'TR001', 'original_trx_id' => 'TRX9', 'refund_trx_id' => 'RFX1',
        'amount' => '50', 'currency' => 'BDT', 'transaction_status' => 'Completed', 'reason' => 'damaged',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->artisan('bkash:migrate-data', ['--from' => 'theihasan', '--force' => true])->assertSuccessful();

    $payment = DB::table('bkash_payments')->where('payment_id', 'TR001')->first();
    expect($payment->trx_id)->toBe('TRX9')
        ->and($payment->merchant_invoice_number)->toBe('INV-1')
        ->and($payment->transaction_status)->toBe('Completed')
        ->and($payment->payer_account)->toBe('01700000000');

    $refund = DB::table('bkash_refunds')->where('refund_trx_id', 'RFX1')->first();
    expect($refund->trx_id)->toBe('TRX9')
        ->and($refund->reason)->toBe('damaged');

    // Source kept intact for review.
    expect(Schema::hasTable('bkash_payments_old'))->toBeTrue();
});

it('migrates existing data from polashmahmud bkashes table', function () {
    Schema::create('bkashes', function ($t) {
        $t->id();
        $t->string('paymentID')->nullable();
        $t->string('trxID')->nullable();
        $t->string('transactionStatus')->nullable();
        $t->string('amount')->nullable();
        $t->string('currency')->nullable();
        $t->string('intent')->nullable();
        $t->string('merchantInvoiceNumber')->nullable();
        $t->string('payerReference')->nullable();
        $t->string('customerMsisdn')->nullable();
        $t->timestamps();
    });

    DB::table('bkashes')->insert([
        'paymentID' => 'P1', 'trxID' => 'T1', 'transactionStatus' => 'Completed', 'amount' => '200',
        'currency' => 'BDT', 'intent' => 'sale', 'merchantInvoiceNumber' => 'INV-9', 'payerReference' => 'x',
        'customerMsisdn' => '01711111111', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->artisan('bkash:migrate-data', ['--from' => 'polashmahmud', '--force' => true])->assertSuccessful();

    $payment = DB::table('bkash_payments')->where('payment_id', 'P1')->first();
    expect($payment->trx_id)->toBe('T1')
        ->and($payment->merchant_invoice_number)->toBe('INV-9')
        ->and($payment->payer_account)->toBe('01711111111');
});

it('rejects an unknown source', function () {
    $this->artisan('bkash:migrate-data', ['--from' => 'nope'])->assertFailed();
});
