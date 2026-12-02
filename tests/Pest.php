<?php

use Nafiur\Bkash\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

// Shared Http::fake() response bodies for feature tests.

function tokenResponse(): array
{
    return [
        'statusCode' => '0000',
        'statusMessage' => 'Successful',
        'id_token' => 'test-id-token',
        'refresh_token' => 'test-refresh-token',
        'expires_in' => 3600,
    ];
}

function completedPayment(): array
{
    return [
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'trxId' => 'TRX9',
        'transactionStatus' => 'Completed',
        'amount' => '100',
        'currency' => 'BDT',
    ];
}

function alreadyCompletedError(): array
{
    // Official bKash execute error example (externalCode 2062).
    return [
        'internalCode' => 'payment_already_completed',
        'externalCode' => '2062',
        'errorMessageEn' => 'The payment has already been completed',
        'errorMessageBn' => null,
    ];
}
