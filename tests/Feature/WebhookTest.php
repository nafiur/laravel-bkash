<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\Events\WebhookReceived;

/**
 * Build a validly-signed SNS envelope using the test-only fixture key.
 * The matching certificate is served via Http::fake().
 */
function signedEnvelope(array $overrides = []): array
{
    $keyPem = file_get_contents(__DIR__ . '/../fixtures/webhook-test-key.pem');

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
            file_get_contents(__DIR__ . '/../fixtures/webhook-test-cert.pem')
        ),
    ]);
}

it('returns 404 when webhooks are not enabled', function () {
    $this->postJson('/bkash/webhook', signedEnvelope())->assertNotFound();
});

it('accepts a signed notification and dispatches WebhookReceived', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookReceived::class]);
    serveWebhookCert();

    $this->postJson('/bkash/webhook', signedEnvelope())->assertNoContent();

    Event::assertDispatched(WebhookReceived::class, fn ($event) => $event->message['trxId'] === 'TRX9');
});

it('rejects a tampered notification with 401', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookReceived::class]);
    serveWebhookCert();

    // Sign the original envelope, then tamper with the payload afterwards
    // (as an attacker in the middle would).
    $envelope = signedEnvelope();
    $envelope['Message'] = json_encode(['paymentId' => 'HACKED']);

    $this->postJson('/bkash/webhook', $envelope)->assertUnauthorized();

    Event::assertNotDispatched(WebhookReceived::class);
});

it('rejects an untrusted signing certificate host', function () {
    config(['bkash.webhooks.enabled' => true]);

    $this->postJson('/bkash/webhook', signedEnvelope([
        'SigningCertURL' => 'https://attacker.example.com/cert.pem',
    ]))->assertUnauthorized();
});

it('confirms a subscription by visiting the subscribe url', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookReceived::class]);

    Http::fake([
        '*amazonaws.com*cert.pem' => Http::response(
            file_get_contents(__DIR__ . '/../fixtures/webhook-test-cert.pem')
        ),
        '*amazonaws.com*subscribe*' => Http::response('OK'),
    ]);

    $envelope = signedEnvelope([
        'Type' => 'SubscriptionConfirmation',
        'SubscribeURL' => 'https://sns.ap-southeast-1.amazonaws.com/subscribe?token=abc',
    ]);

    $this->postJson('/bkash/webhook', $envelope)->assertNoContent();

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/subscribe?token=abc'));
    Event::assertNotDispatched(WebhookReceived::class);
});

it('processes a replayed notification exactly once', function () {
    config(['bkash.webhooks.enabled' => true]);
    Event::fake([WebhookReceived::class]);
    serveWebhookCert();

    $envelope = signedEnvelope(['MessageId' => 'msg-replay']);

    $this->postJson('/bkash/webhook', $envelope)->assertNoContent();
    $this->postJson('/bkash/webhook', $envelope)->assertNoContent();

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
});
