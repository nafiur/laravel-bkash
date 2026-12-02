<?php

namespace Nafiur\Bkash\Services;

use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\DTOs\RefundResponse;
use Nafiur\Bkash\Exceptions\BkashRefundException;

class RefundService
{
    public function __construct(protected BkashHttpClient $client) {}

    public function refund(array $data): RefundResponse
    {
        $payload = [
            'paymentId' => $data['payment_id'] ?? $data['paymentId'] ?? $data['paymentID'] ?? '',
            'trxId' => $data['trx_id'] ?? $data['trxId'] ?? $data['trxID'] ?? '',
            'refundAmount' => (string) ($data['refund_amount'] ?? $data['refundAmount'] ?? $data['amount'] ?? ''),
            'sku' => $data['sku'] ?? '',
            'reason' => $data['reason'] ?? '',
        ];

        foreach (['paymentId', 'trxId', 'refundAmount', 'sku', 'reason'] as $field) {
            if ($payload[$field] === '') {
                throw new BkashRefundException("Refund field [{$field}] is required.", 0, 'VALIDATION', $payload);
            }
        }

        $response = $this->client->post('refund.create', $payload, BkashRefundException::class);
        return RefundResponse::fromArray($response);
    }

    public function status(string $paymentId, string $trxId): RefundResponse
    {
        $response = $this->client->post('refund.status', [
            'paymentId' => $paymentId,
            'trxId' => $trxId,
        ], BkashRefundException::class);

        return RefundResponse::fromArray($response);
    }
}
