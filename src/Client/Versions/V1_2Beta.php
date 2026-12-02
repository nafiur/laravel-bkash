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

    protected function defaultEndpoints(): array
    {
        return [
            'token.grant' => 'checkout/token/grant',
            'token.refresh' => 'checkout/token/refresh',
            'payment.create' => 'checkout/create',
            'payment.execute' => 'checkout/execute',
            'payment.query' => 'checkout/payment/status',
            'payment.search' => 'checkout/general/searchTransaction',
            'refund.create' => 'checkout/payment/refund',
            'refund.status' => 'checkout/payment/refund',
            'agreement.create' => 'checkout/agreement/create',
            'agreement.execute' => 'checkout/agreement/execute',
            'agreement.query' => 'checkout/agreement/status',
            'agreement.cancel' => 'checkout/agreement/cancel',
        ];
    }

    public function requestKeyMap(): array
    {
        return [
            'paymentId' => 'paymentID',
            'trxId' => 'trxID',
            'refundAmount' => 'amount',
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
        ];
    }
}
