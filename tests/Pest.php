<?php

use Illuminate\Support\Facades\Http;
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

/**
 * Build a validly-signed SNS envelope using the test-only fixture key.
 * The matching certificate is served via Http::fake().
 */
function signedEnvelope(array $overrides = []): array
{
    $keyPem = file_get_contents(__DIR__.'/fixtures/webhook-test-key.pem');

    $envelope = array_merge([
        'Type' => 'Notification',
        'MessageId' => 'msg-123',
        'TopicArn' => 'arn:aws:sns:ap-southeast-1:123456789012:bkash-transactions',
        'Timestamp' => '2026-12-02T10:00:00.000Z',
        'SignatureVersion' => '1',
        'SigningCertURL' => 'https://sns.ap-southeast-1.amazonaws.com/simple-notification-service-test-cert.pem',
        'Message' => json_encode([
            'paymentId' => 'TR001',
            'trxId' => 'TRX9',
            'transactionStatus' => 'Completed',
            'amount' => '100',
        ]),
    ], $overrides);

    $stringToSign = '';

    foreach (['Message', 'MessageId', 'Subject', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type'] as $field) {
        if (isset($envelope[$field])) {
            $stringToSign .= "{$field}\n{$envelope[$field]}\n";
        }
    }

    openssl_sign($stringToSign, $signature, openssl_pkey_get_private($keyPem), OPENSSL_ALGO_SHA1);
    $envelope['Signature'] = base64_encode($signature);

    return $envelope;
}

function serveWebhookCert(): void
{
    Http::fake([
        '*amazonaws.com*cert.pem' => Http::response(
            file_get_contents(__DIR__.'/fixtures/webhook-test-cert.pem')
        ),
    ]);
}
