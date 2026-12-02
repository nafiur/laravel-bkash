<?php

use Nafiur\Bkash\DTOs\PaymentResponse;

it('maps payment response fields', function () {
    $response = PaymentResponse::fromArray([
        'paymentId' => 'TR001',
        'trxId' => 'TRX001',
        'transactionStatus' => 'Completed',
        'bkashURL' => 'https://bkash.test/pay',
        'amount' => '100',
    ]);

    expect($response->paymentId())->toBe('TR001')
        ->and($response->trxId())->toBe('TRX001')
        ->and($response->isCompleted())->toBeTrue()
        ->and($response->bkashUrl())->toBe('https://bkash.test/pay');
});
