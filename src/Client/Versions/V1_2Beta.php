<?php

namespace Nafiur\Bkash\Client\Versions;

use Nafiur\Bkash\Client\AbstractVersionProfile;

/**
 * Legacy bKash Tokenized Checkout (v1.2.0-beta).
 *
 * Endpoint paths and wire field names differ from v2, so this profile maps
 * canonical (v2 style) keys to the legacy wire format in both directions.
 */
class V1_2Beta extends AbstractVersionProfile
{
    public function name(): string
    {
        return 'v1.2.0-beta';
    }

    public function baseUri(): string
    {
        return '/v1.2.0-beta/tokenized';
    }

    public function requestKeyMap(): array
    {
        return [
            'paymentId' => 'paymentID',
            'trxId' => 'trxID',
            'refundAmount' => 'amount',
            'agreementId' => 'agreementID',
        ];
    }

    public function responseKeyMap(): array
    {
        return [
            'paymentID' => 'paymentId',
            'trxID' => 'trxId',
            'customerMsisdn' => 'payerAccount',
            'originalTrxID' => 'originalTrxId',
            'refundTrxID' => 'refundTrxId',
            'agreementID' => 'agreementId',
        ];
    }

    /**
     * Legacy `create` is a shared endpoint discriminated by `mode`:
     * 0000 = create agreement, 0001 = payment with agreement,
     * 0011 = payment without agreement (checkout URL).
     */
    public function prepareRequest(string $logicalEndpoint, array $payload): array
    {
        $payload = $this->translateRequest($payload);

        $mode = match ($logicalEndpoint) {
            'agreement.create' => '0000',
            'agreementPayment.create' => '0001',
            'payment.create' => isset($payload['agreementID']) ? '0001' : '0011',
            default => null,
        };

        if ($mode !== null && ! array_key_exists('mode', $payload)) {
            $payload['mode'] = $mode;
        }

        // Legacy agreement execute shares checkout/execute, which keys on
        // paymentID, not the v2 `agreementId`.
        if ($logicalEndpoint === 'agreement.execute' && array_key_exists('agreementID', $payload)) {
            $payload['paymentID'] = $payload['agreementID'];
            unset($payload['agreementID']);
        }

        return $payload;
    }

    protected function defaultEndpoints(): array
    {
        return [
            'token.grant' => 'checkout/token/grant',
            'token.refresh' => 'checkout/token/refresh',
            'payment.create' => 'checkout/create',
            'payment.execute' => 'checkout/execute',
            'payment.query' => 'checkout/payment/status',
            'payment.search' => 'checkout/general/searchTransaction',
            // Legacy capture path is undocumented; void has a distinct
            // confirm path. Both can be corrected via endpoint_overrides.
            'payment.capture' => 'checkout/payment/capture',
            'payment.void' => 'checkout/payment/confirm/capture/void',
            'refund.create' => 'checkout/payment/refund',
            'refund.status' => 'checkout/payment/refund',
            // Legacy has no dedicated agreement create/execute paths:
            // `create` + `mode=0000` creates an agreement, and `execute`
            // finalizes it (same endpoints as payments, per official docs).
            'agreement.create' => 'checkout/create',
            'agreement.execute' => 'checkout/execute',
            'agreement.query' => 'checkout/agreement/status',
            'agreement.cancel' => 'checkout/agreement/cancel',
            'agreementPayment.create' => 'checkout/create',
            'agreementPayment.execute' => 'checkout/execute',
        ];
    }
}
