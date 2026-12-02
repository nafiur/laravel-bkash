<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Models\BkashRequestLog;

it('does not write bkash_logs when database logging is disabled', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    expect(BkashRequestLog::count())->toBe(0);
});

it('persists a redacted audit row for each api call when enabled', function () {
    config(['bkash.logging.database' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001', 'transactionStatus' => 'Initiated']),
    ]);

    (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    $log = BkashRequestLog::where('endpoint', 'payment.create')->first();

    expect($log)->not->toBeNull()
        ->and($log->failed)->toBeFalse()
        ->and($log->http_status)->toBe(200)
        ->and($log->correlation_id)->not->toBeEmpty()
        ->and($log->account)->toBe('default')
        ->and($log->version)->toBe('v2')
        ->and($log->duration_ms)->not->toBeNull()
        ->and($log->request['amount'])->toBe('100')
        ->and($log->response['paymentId'])->toBe('TR001');
});

it('never stores secrets in the audit table', function () {
    config(['bkash.logging.database' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    $json = json_encode(BkashRequestLog::all(['request', 'response'])->toArray());

    expect($json)->not->toContain(config('bkash.accounts.default.app_secret'))
        ->and($json)->not->toContain('test-app-secret')
        ->and($json)->not->toContain('test-id-token');
});

it('records failed calls with error message', function () {
    config(['bkash.logging.database' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response([
            'statusCode' => '400',
            'errorMessageEn' => 'Invalid request body',
        ], 400),
    ]);

    try {
        (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
    } catch (Throwable) {
        // expected
    }

    $log = BkashRequestLog::where('endpoint', 'payment.create')->first();

    expect($log->failed)->toBeTrue()
        ->and($log->http_status)->toBe(400)
        ->and($log->error)->toContain('Invalid request body');
});

it('never breaks payments when the log table is missing', function () {
    config(['bkash.logging.database' => true]);

    Schema::drop('bkash_logs');

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    expect($payment->paymentId())->toBe('TR001');
});
