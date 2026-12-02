<?php

namespace Nafiur\Bkash\Services;

use Illuminate\Http\Client\ConnectionException;
use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Events\PaymentCreated;
use Nafiur\Bkash\Exceptions\BkashPaymentException;
use Throwable;

class PaymentService
{
    /**
     * bKash error codes indicating the payment was already executed.
     * On these, the safe path is to Query and return the actual state.
     *
     * 2062: The payment has already been completed
     * 2068: Transaction has already been completed
     * 2117: The payment execution has already been completed
     * 2119: The authorized payment has already been processed
     */
    public const EXECUTE_ALREADY_COMPLETED = ['2062', '2068', '2117', '2119'];

    public function __construct(protected BkashHttpClient $client, protected array $config = [], protected string $account = 'default') {}

    public function create(array $data): PaymentResponse
    {
        $merchantInvoiceNumber = (string) ($data['merchant_invoice_number'] ?? $data['merchantInvoiceNumber'] ?? $data['invoice'] ?? '');

        // bKash rejects an empty/space payerReference; fall back to the
        // invoice number so checkout always sends a usable reference.
        $payerReference = trim((string) ($data['payer_reference'] ?? $data['payerReference'] ?? ''));
        if ($payerReference === '') {
            $payerReference = $merchantInvoiceNumber !== '' ? $merchantInvoiceNumber : ' ';
        }

        $payload = [
            'payerReference' => $payerReference,
            'callbackURL' => $data['callback_url'] ?? $data['callbackURL'] ?? $this->defaultCallbackUrl(),
            'amount' => (string) ($data['amount'] ?? ''),
            'currency' => $data['currency'] ?? 'BDT',
            'intent' => $data['intent'] ?? 'sale',
            'merchantInvoiceNumber' => $merchantInvoiceNumber,
        ];

        foreach (['subMerchantName' => 'sub_merchant_name', 'merchantAssociationInfo' => 'merchant_association_info'] as $apiKey => $snake) {
            $value = $data[$apiKey] ?? $data[$snake] ?? null;
            if ($value !== null && $value !== '') {
                $payload[$apiKey] = $value;
            }
        }

        $response = $this->client->post('payment.create', $payload, BkashPaymentException::class);

        $payment = PaymentResponse::fromArray($response);
        event(new PaymentCreated($payment));

        return $payment;
    }

    public function execute(string $paymentId): PaymentResponse
    {
        $response = $this->client->post('payment.execute', ['paymentId' => $paymentId], BkashPaymentException::class);

        return PaymentResponse::fromArray($response);
    }

    /**
     * Execute with recovery, following official bKash guidance:
     * if Execute times out or reports "already completed", Query the
     * payment and return its actual state. Any other error is rethrown.
     */
    public function executeSafely(string $paymentId): PaymentResponse
    {
        try {
            return $this->execute($paymentId);
        } catch (ConnectionException|BkashPaymentException $e) {
            return $this->recoverFromExecuteFailure($paymentId, $e);
        }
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

    /**
     * Capture a previously authorized payment (Auth & Capture flow).
     * Create with intent 'authorization' and execute first; the payment
     * must be in 'Authorized' state.
     */
    public function capture(string $paymentId, ?string $amount = null): PaymentResponse
    {
        $payload = ['paymentId' => $paymentId];

        if ($amount !== null) {
            $payload['amount'] = $amount;
        }

        $response = $this->client->post('payment.capture', $payload, BkashPaymentException::class);

        return PaymentResponse::fromArray($response);
    }

    /**
     * Void (cancel) an authorized payment, e.g. when the booked
     * product or service cannot be delivered.
     */
    public function void(string $paymentId): PaymentResponse
    {
        $response = $this->client->post('payment.void', ['paymentId' => $paymentId], BkashPaymentException::class);

        return PaymentResponse::fromArray($response);
    }

    protected function recoverFromExecuteFailure(string $paymentId, Throwable $e): PaymentResponse
    {
        if ($e instanceof BkashPaymentException
            && ! in_array($e->errorCode(), self::EXECUTE_ALREADY_COMPLETED, true)) {
            throw $e;
        }

        try {
            $payment = $this->query($paymentId);

            if ($payment->isCompleted()) {
                return $payment;
            }
        } catch (Throwable) {
            // Query failed too; fall through and surface the original error.
        }

        throw $e;
    }

    protected function defaultCallbackUrl(): string
    {
        $account = $this->config['accounts'][$this->account] ?? [];

        return (string) ($account['callback_url'] ?? config('app.url').'/bkash/callback');
    }
}
