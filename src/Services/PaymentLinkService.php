<?php

namespace Nafiur\Bkash\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Signed, expiring payment links ("invoice links"): create a URL,
 * share it with the customer, and they pay through bKash when ready.
 *
 *     $url = Bkash::paymentLink()->create([
 *         'amount' => 500,
 *         'invoice' => 'INV-100',
 *         'expires_at' => now()->addDays(3), // optional, default: 7 days
 *     ]);
 */
class PaymentLinkService
{
    public const DEFAULT_EXPIRY_DAYS = 7;

    public function __construct(protected array $config = []) {}

    public function create(array $data): string
    {
        $payload = [
            'amount' => (string) ($data['amount'] ?? ''),
            'invoice' => (string) ($data['invoice'] ?? $data['merchant_invoice_number'] ?? ''),
            'name' => (string) ($data['name'] ?? ''),
        ];

        foreach (['amount', 'invoice'] as $field) {
            if ($payload[$field] === '') {
                throw new \InvalidArgumentException("Payment link field [{$field}] is required.");
            }
        }

        $expiresAt = isset($data['expires_at'])
            ? Carbon::parse($data['expires_at'])
            : now()->addDays((int) ($this->config['payment_links']['expiry_days'] ?? self::DEFAULT_EXPIRY_DAYS));

        return URL::signedRoute('bkash.link.show', [
            'payload' => $this->encode($payload),
        ], $expiresAt);
    }

    /**
     * Decode and validate a link payload. Returns null when malformed.
     */
    public function parse(string $payload): ?array
    {
        $decoded = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);

        if (! is_array($decoded) || empty($decoded['amount']) || empty($decoded['invoice'])) {
            return null;
        }

        return $decoded;
    }

    protected function encode(array $payload): string
    {
        return rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    }
}
