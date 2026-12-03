<?php

namespace Nafiur\Bkash\Testing;

use Nafiur\Bkash\Client\BkashHttpClient;

/**
 * Fake transport for Bkash::fake(): real services (validation, guards,
 * events, safe execution) run against canned responses instead of HTTP.
 */
class BkashFakeHttpClient extends BkashHttpClient
{
    public function __construct(
        public array &$calls,
        protected array $responses = [],
        protected array $failures = [],
    ) {
        // Deliberately not calling the parent constructor: nothing in the
        // faked code path touches the real config/token/profile.
    }

    public function post(string $logicalEndpoint, array $payload = [], ?string $exceptionClass = null): array
    {
        $this->calls[] = ['endpoint' => $logicalEndpoint, 'payload' => $payload];

        if (isset($this->failures[$logicalEndpoint])) {
            $failure = $this->failures[$logicalEndpoint];

            throw new $failure['exception'](
                $failure['message'],
                (int) ($failure['code'] ?? 0),
                $failure['errorCode'] ?? null,
                $failure['raw'] ?? []
            );
        }

        return $this->responses[$logicalEndpoint] ?? $this->defaultResponse($logicalEndpoint);
    }

    protected function defaultResponse(string $logicalEndpoint): array
    {
        return match ($logicalEndpoint) {
            'token.grant', 'token.refresh' => [
                'statusCode' => '0000',
                'statusMessage' => 'Successful',
                'id_token' => 'fake-id-token',
                'refresh_token' => 'fake-refresh-token',
                'expires_in' => 3600,
            ],
            'payment.create' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKE0001',
                'bkashURL' => 'https://sandbox.payment.bkash.com/fake-redirect',
                'transactionStatus' => 'Initiated',
            ],
            'agreementPayment.create' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKEAGR1',
                'bkashURL' => 'https://sandbox.payment.bkash.com/fake-redirect',
                'transactionStatus' => 'Initiated',
            ],
            'payment.execute', 'agreementPayment.execute', 'payment.query', 'payment.search' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKE0001',                'trxId' => 'TRXFAKE0001',
                'transactionStatus' => 'Completed',
                'amount' => '100',
                'currency' => 'BDT',
            ],
            'payment.capture' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKE0001',
                'trxId' => 'TRXFAKE0001',
                'transactionStatus' => 'Completed',
            ],
            'payment.void' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKE0001',
                'transactionStatus' => 'Void',
            ],
            'refund.create' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKE0001',
                'trxId' => 'TRXFAKE0001',
                'refundTrxId' => 'RFXFAKE0001',
                'refundAmount' => '100',
                'transactionStatus' => 'Completed',
            ],
            'refund.status' => [
                'statusCode' => '0000',
                'originalTrxId' => 'TRXFAKE0001',
                'originalTrxAmount' => '100',
                'refundTransactions' => [
                    ['refundTrxId' => 'RFXFAKE0001', 'refundAmount' => '100', 'refundTransactionStatus' => 'Completed'],
                ],
            ],
            'agreement.create' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKEAGR1',
                'agreementId' => 'AGMFAKE0001',
                'bkashURL' => 'https://sandbox.payment.bkash.com/fake-agreement',
                'agreementStatus' => 'Initiated',
            ],
            'agreement.execute' => [
                'statusCode' => '0000',
                'paymentId' => 'TRFAKEAGR1',
                'agreementId' => 'AGMFAKE0001',
                'agreementStatus' => 'Completed',
                'payerAccount' => '01700000000',
            ],
            'agreement.query' => [
                'statusCode' => '0000',
                'agreementId' => 'AGMFAKE0001',
                'agreementStatus' => 'Completed',
            ],
            'agreement.cancel' => [
                'statusCode' => '0000',
                'agreementId' => 'AGMFAKE0001',
                'agreementStatus' => 'Cancelled',
            ],
            default => ['statusCode' => '0000', 'statusMessage' => 'Successful'],
        };
    }
}
