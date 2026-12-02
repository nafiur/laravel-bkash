<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\Events\WebhookFailed;
use Nafiur\Bkash\Events\WebhookReceived;
use Nafiur\Bkash\Exceptions\BkashWebhookException;
use Nafiur\Bkash\Models\BkashWebhook;
use Throwable;

/**
 * Receives bKash transaction webhooks (AWS SNS format).
 *
 * Every notification is verified against the SNS signing certificate
 * before any processing, SubscriptionConfirmation requests are confirmed
 * via the SubscribeURL, and MessageIds are remembered to block replays.
 *
 * @see https://developer.bka.sh (Webhook / IPN section)
 */
class BkashWebhookController extends Controller
{
    /**
     * SNS fields that take part in the signature (SignatureVersion 1).
     */
    protected const SIGNABLE_FIELDS = [
        'Message',
        'MessageId',
        'Subject',
        'SubscribeURL',
        'Timestamp',
        'Token',
        'TopicArn',
        'Type',
    ];

    /**
     * Already-processed MessageIds are skipped for this long (SNS retries).
     */
    protected const REPLAY_TTL_HOURS = 24;

    protected function confirmSubscription(array $envelope): mixed
    {
        $subscribeUrl = (string) ($envelope['SubscribeURL'] ?? '');

        if ($subscribeUrl !== '' && $this->validSubscribeUrl($subscribeUrl)) {
            try {
                Http::timeout(10)->get($subscribeUrl);
            } catch (Throwable) {
                // SNS will retry the confirmation; a failed GET is not fatal.
            }
        }

        return response()->noContent();
    }

    protected function handleNotification(array $envelope, string $type): mixed
    {
        $messageId = (string) ($envelope['MessageId'] ?? '');

        // Replay protection: SNS redelivers notifications; process each
        // MessageId exactly once.
        $cacheKey = 'bkash_webhook_'.hash('sha256', $messageId);
        $store = Cache::store($this->cacheStore());

        if ($messageId !== '' && $store->has($cacheKey)) {
            return response()->noContent();
        }

        $message = json_decode((string) ($envelope['Message'] ?? ''), true) ?: [];

        if ($message !== []) {
            event(new WebhookReceived($message, $envelope));

            if (config('bkash.features.persist_payments', false)) {
                BkashWebhook::record($message, $envelope, $type);
            }
        }

        if ($messageId !== '') {
            $store->put($cacheKey, true, now()->addHours(self::REPLAY_TTL_HOURS));
        }

        return response()->noContent();
    }

    /**
     * Verify the SNS envelope signature (SignatureVersion 1, SHA1)
     * against the certificate published at SigningCertURL.
     */
    protected function verifySignature(array $envelope): void
    {
        if (($envelope['SignatureVersion'] ?? '') !== '1') {
            throw new BkashWebhookException(
                'Unsupported webhook SignatureVersion.',
                0,
                'WEBHOOK_SIGNATURE',
                $envelope
            );
        }

        $certUrl = (string) ($envelope['SigningCertURL'] ?? '');

        if (! $this->validCertUrl($certUrl)) {
            throw new BkashWebhookException(
                'Invalid webhook signing certificate URL.',
                0,
                'WEBHOOK_SIGNATURE',
                ['SigningCertURL' => $certUrl]
            );
        }

        $signature = base64_decode((string) ($envelope['Signature'] ?? ''), true);

        if ($signature === false || $signature === '') {
            throw new BkashWebhookException(
                'Missing or malformed webhook signature.',
                0,
                'WEBHOOK_SIGNATURE',
                $envelope
            );
        }

        $verified = openssl_verify(
            $this->stringToSign($envelope),
            $signature,
            $this->fetchCert($certUrl),
            OPENSSL_ALGO_SHA1
        );

        if ($verified !== 1) {
            throw new BkashWebhookException(
                'Webhook signature verification failed.',
                0,
                'WEBHOOK_SIGNATURE',
                $envelope
            );
        }
    }

    protected function stringToSign(array $envelope): string
    {
        $stringToSign = '';

        foreach (self::SIGNABLE_FIELDS as $field) {
            if (isset($envelope[$field])) {
                $stringToSign .= "{$field}\n{$envelope[$field]}\n";
            }
        }

        return $stringToSign;
    }

    /**
     * bKash publishes SNS certificates only from AWS HTTPS hosts.
     */
    protected function validCertUrl(string $url): bool
    {
        $parsed = parse_url($url);

        return ! empty($parsed['scheme'])
            && ! empty($parsed['host'])
            && $parsed['scheme'] === 'https'
            && str_ends_with($url, '.pem')
            && (bool) preg_match('/^sns\.[a-zA-Z0-9\-]{3,}\.amazonaws\.com(\.cn)?$/', $parsed['host']);
    }

    protected function validSubscribeUrl(string $url): bool
    {
        $parsed = parse_url($url);

        return ! empty($parsed['scheme'])
            && ! empty($parsed['host'])
            && $parsed['scheme'] === 'https'
            && str_ends_with($parsed['host'], '.amazonaws.com');
    }

    /**
     * Download (and cache) the SNS signing certificate.
     */
    protected function fetchCert(string $certUrl): string
    {
        $cacheKey = 'bkash_webhook_cert_'.hash('sha256', $certUrl);
        $store = Cache::store($this->cacheStore());

        return (string) $store->remember(
            $cacheKey,
            now()->addDay(),
            fn () => Http::timeout(10)->get($certUrl)->body()
        );
    }

    protected function cacheStore(): ?string
    {
        return config('bkash.cache.store');
    }

    public function __invoke(Request $request)
    {
        if (! config('bkash.webhooks.enabled', false)) {
            return response('Not found.', 404);
        }

        $envelope = $request->input();

        if (! is_array($envelope) || $envelope === []) {
            return response('Invalid webhook payload.', 400);
        }

        $type = (string) $request->header('X-Amz-Sns-Message-Type', (string) ($envelope['Type'] ?? ''));

        try {
            $this->verifySignature($envelope);
        } catch (BkashWebhookException $e) {
            // Surface rejections for alerting before denying the request.
            event(new WebhookFailed($e->getMessage(), $envelope));

            return response('Invalid webhook signature.', 401);
        }

        return match ($type) {
            'SubscriptionConfirmation' => $this->confirmSubscription($envelope),
            'Notification' => $this->handleNotification($envelope, $type),
            default => response('Unsupported webhook message type.', 400),
        };
    }
}
