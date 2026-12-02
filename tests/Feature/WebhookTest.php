<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\Events\WebhookReceived;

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
            file_get_contents(__DIR__.'/../fixtures/webhook-test-cert.pem')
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
