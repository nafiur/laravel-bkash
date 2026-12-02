<?php

namespace Nafiur\Bkash\Services;

use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Exceptions\BkashPaymentException;

class PaymentService
{
    public function __construct(protected BkashHttpClient $client, protected array $config = [], protected string $account = 'default') {}

    public function create(array $data): PaymentResponse
    {
        $payload = [
            'payerReference' => $data['payer_reference'] ?? $data['payerReference'] ?? ' ',
            'callbackURL' => $data['callback_url'] ?? $data['callbackURL'] ?? $this->defaultCallbackUrl(),
            'amount' => (string) ($data['amount'] ?? ''),
            'currency' => $data['currency'] ?? 'BDT',
            'intent' => $data['intent'] ?? 'sale',
            'merchantInvoiceNumber' => $data['merchant_invoice_number'] ?? $data['merchantInvoiceNumber'] ?? $data['invoice'] ?? '',
        ];

        foreach (['subMerchantName' => 'sub_merchant_name', 'merchantAssociationInfo' => 'merchant_association_info'] as $apiKey => $snake) {
            $value = $data[$apiKey] ?? $data[$snake] ?? null;
            if ($value !== null && $value !== '') {
                $payload[$apiKey] = $value;
            }
        }

        $response = $this->client->post('payment.create', $payload, BkashPaymentException::class);

        return PaymentResponse::fromArray($response);
    }

    public function execute(string $paymentId): PaymentResponse
    {
        $response = $this->client->post('payment.execute', ['paymentId' => $paymentId], BkashPaymentException::class);
        return PaymentResponse::fromArray($response);
    }

    public function query(string $paymentId): PaymentResponse
    {
        $response = $this->client->post('payment.query', ['paymentId' => $paymentId], BkashPaymentException::class);
        return PaymentResponse::fromArray($response);
    }

    public function search(string $trxId): PaymentResponse
    {
        $response = $this->client->post('payment.search', ['trxId' => $trxId], BkashPaymentException::class);
        return PaymentResponse::fromArray($response);
    }

    protected function defaultCallbackUrl(): string
    {
        $account = $this->config['accounts'][$this->account] ?? [];
        return (string) ($account['callback_url'] ?? config('app.url') . '/bkash/callback');
    }
}
