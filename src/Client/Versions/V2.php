<?php

namespace Nafiur\Bkash\Client\Versions;

use Nafiur\Bkash\Client\AbstractVersionProfile;

class V2 extends AbstractVersionProfile
{
    public function name(): string
    {
        return 'v2';
    }

    public function baseUri(): string
    {
        return '/v2/tokenized-checkout';
    }

    protected function defaultEndpoints(): array
    {
        return [
            'token.grant' => 'auth/grant-token',
            'token.refresh' => 'auth/refresh-token',
            'payment.create' => 'payment/create',
            'payment.execute' => 'payment/execute',
            'payment.query' => 'query/payment',
            'payment.search' => 'general/search-transaction',
            'payment.capture' => 'payment/capture',
            'payment.void' => 'payment/void',
            'refund.create' => 'refund/payment/transaction',
            'refund.status' => 'refund/payment/status',
            'agreement.create' => 'agreement/create',
            'agreement.execute' => 'agreement/execute',
            'agreement.query' => 'agreement/status',
            'agreement.cancel' => 'agreement/cancel',
            'agreementPayment.create' => 'payment-with-agreement/create',
            'agreementPayment.execute' => 'payment-with-agreement/execute',
        ];
    }
}
