<?php

namespace Nafiur\Bkash\Services;

use Illuminate\Http\Client\ConnectionException;
use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\DTOs\AgreementResponse;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\Events\AgreementCreated;
use Nafiur\Bkash\Events\AgreementExecuted;
use Nafiur\Bkash\Exceptions\BkashAgreementException;
use Nafiur\Bkash\Exceptions\BkashPaymentException;
use Nafiur\Bkash\Models\BkashAgreement;
use Throwable;

/**
 * Tokenized Checkout agreement (recurring payment) flow:
 * create/execute an agreement, query or cancel it, and charge
 * against a saved agreement (payment-with-agreement).
 */
class AgreementService
{
    /**
     * bKash error codes indicating the charge was already executed.
     * Same family as PaymentService::EXECUTE_ALREADY_COMPLETED.
     */
    public const CHARGE_ALREADY_COMPLETED = ['2062', '2068', '2117', '2119'];

    public function __construct(
        protected BkashHttpClient $client,
        protected array $config = [],
        protected string $account = 'default',
    ) {}

    /**
     * Create an agreement request for a customer wallet.
     * Redirect the customer to the returned bkashURL; they confirm
     * with wallet number + OTP, then finalize with execute().
     */
    public function create(string $payerReference, ?string $callbackUrl = null): AgreementResponse
    {
        $response = $this->client->post('agreement.create', [
            'payerReference' => $payerReference,
            'callbackURL' => $callbackUrl ?? $this->defaultCallbackUrl(),
        ], BkashAgreementException::class);

        $agreement = AgreementResponse::fromArray($response);
        event(new AgreementCreated($agreement));

        return $agreement;
    }

    /**
     * Finalize an agreement creation request after the success callback.
     * Store the returned agreementId at your end for future charges.
     *
     * NOTE official contract: POST /agreement/execute takes `agreementId`
     * (returned by Create Agreement; callback sends `agreementId`, NOT
     * paymentID!). $agreementId is that value.
     */
    public function execute(string $agreementId): AgreementResponse
    {
        $response = $this->client->post('agreement.execute', [
            'agreementId' => $agreementId,
        ], BkashAgreementException::class);

        $agreement = AgreementResponse::fromArray($response);

        if ($this->shouldPersist()) {
            BkashAgreement::record($agreement, $this->account);
        }

        event(new AgreementExecuted($agreement));

        return $agreement;
    }

    /**
     * Query the current status of an agreement by its agreementId.
     */
    public function status(string $agreementId): AgreementResponse
    {
        $response = $this->client->post('agreement.query', [
            'agreementId' => $agreementId,
        ], BkashAgreementException::class);

        return AgreementResponse::fromArray($response);
    }

    /**
     * Cancel an agreement. The customer can no longer be charged.
     */
    public function cancel(string $agreementId): AgreementResponse
    {
        $response = $this->client->post('agreement.cancel', [
            'agreementId' => $agreementId,
        ], BkashAgreementException::class);

        return AgreementResponse::fromArray($response);
    }

    /**
     * Create (charge) a payment against a saved agreement — the customer
     * only confirms with their wallet PIN on the returned bkashURL.
     */
    public function charge(array $data): PaymentResponse
    {
        $payload = [
            'agreementId' => $data['agreement_id'] ?? $data['agreementId'] ?? '',
            'callbackURL' => $data['callback_url'] ?? $data['callbackURL'] ?? $this->defaultCallbackUrl(),
            'amount' => (string) ($data['amount'] ?? ''),
            'currency' => $data['currency'] ?? 'BDT',
            'intent' => $data['intent'] ?? 'sale',
            'merchantInvoiceNumber' => $data['merchant_invoice_number'] ?? $data['merchantInvoiceNumber'] ?? $data['invoice'] ?? '',
        ];

        foreach (['agreementId', 'amount', 'merchantInvoiceNumber'] as $field) {
            if ($payload[$field] === '') {
                throw new BkashAgreementException("Charge field [{$field}] is required.", 0, 'VALIDATION', $payload);
            }
        }

        $response = $this->client->post('agreementPayment.create', $payload, BkashAgreementException::class);

        return PaymentResponse::fromArray($response);
    }

    /**
     * Finalize an agreement charge after the success callback.
     */
    public function executeCharge(string $paymentId): PaymentResponse
    {
        $response = $this->client->post('agreementPayment.execute', [
            'paymentId' => $paymentId,
        ], BkashPaymentException::class);

        return PaymentResponse::fromArray($response);
    }

    /**
     * Finalize an agreement charge with the same safe recovery used for
     * payments: on timeout or "already completed" errors, fall back to
     * Query Payment and return the actual state.
     */
    public function executeChargeSafely(string $paymentId): PaymentResponse
    {
        try {
            return $this->executeCharge($paymentId);
        } catch (ConnectionException|BkashPaymentException $e) {
            if ($e instanceof BkashPaymentException
                && ! in_array($e->errorCode(), self::CHARGE_ALREADY_COMPLETED, true)) {
                throw $e;
            }

            try {
                $payment = $this->client->post('payment.query', [
                    'paymentId' => $paymentId,
                ], BkashPaymentException::class);

                if (PaymentResponse::fromArray($payment)->isCompleted()) {
                    return PaymentResponse::fromArray($payment);
                }
            } catch (Throwable) {
                // Query failed too; surface the original error below.
            }

            throw $e;
        }
    }

    protected function defaultCallbackUrl(): string
    {
        $account = $this->config['accounts'][$this->account] ?? [];

        return (string) ($account['callback_url'] ?? config('app.url').'/bkash/callback');
    }

    protected function shouldPersist(): bool
    {
        return (bool) ($this->config['features']['persist_payments'] ?? false);
    }
}
