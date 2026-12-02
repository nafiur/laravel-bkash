<?php

use Nafiur\Bkash\Client\AbstractVersionProfile;
use Nafiur\Bkash\Client\VersionRegistry;
use Nafiur\Bkash\Client\Versions\V1_2Beta;
use Nafiur\Bkash\Client\Versions\V2;
use Nafiur\Bkash\Exceptions\BkashException;

it('builds v2 endpoint urls', function () {
    $profile = new V2();

    expect($profile->url('payment.create'))->toBe('/v2/tokenized-checkout/payment/create')
        ->and($profile->url('token.grant'))->toBe('/v2/tokenized-checkout/auth/grant-token')
        ->and($profile->url('refund.create'))->toBe('/v2/tokenized-checkout/refund/payment/transaction');
});

it('builds legacy v1.2.0-beta endpoint urls', function () {
    $profile = new V1_2Beta();

    expect($profile->url('payment.create'))->toBe('/v1.2.0-beta/tokenized/checkout/create')
        ->and($profile->url('payment.query'))->toBe('/v1.2.0-beta/tokenized/checkout/payment/status');
});

it('translates legacy request keys to the wire format', function () {
    $profile = new V1_2Beta();

    $wire = $profile->translateRequest([
        'paymentId' => 'TR1',
        'trxId' => 'TRX1',
        'refundAmount' => '10',
        'sku' => 'SKU',
        'reason' => 'test',
    ]);

    expect($wire)->toBe([
        'paymentID' => 'TR1',
        'trxID' => 'TRX1',
        'amount' => '10',
        'sku' => 'SKU',
        'reason' => 'test',
    ]);
});

it('translates legacy response keys to canonical v2 keys', function () {
    $profile = new V1_2Beta();

    $canonical = $profile->translateResponse([
        'statusCode' => '0000',
        'paymentID' => 'TR1',
        'trxID' => 'TRX1',
        'customerMsisdn' => '01700000000',
        'transactionStatus' => 'Completed',
    ]);

    expect($canonical)->toBe([
        'statusCode' => '0000',
        'paymentId' => 'TR1',
        'trxId' => 'TRX1',
        'payerAccount' => '01700000000',
        'transactionStatus' => 'Completed',
    ]);
});

it('builds legacy agreement endpoints on shared paths', function () {
    $profile = new V1_2Beta();

    // Legacy has no dedicated agreement create/execute paths; they share
    // the payment endpoints, discriminated by the `mode` body field.
    expect($profile->url('agreement.create'))->toBe('/v1.2.0-beta/tokenized/checkout/create')
        ->and($profile->url('agreement.execute'))->toBe('/v1.2.0-beta/tokenized/checkout/execute')
        ->and($profile->url('agreement.query'))->toBe('/v1.2.0-beta/tokenized/checkout/agreement/status')
        ->and($profile->url('agreement.cancel'))->toBe('/v1.2.0-beta/tokenized/checkout/agreement/cancel');
});

it('injects the legacy mode discriminator per endpoint', function () {
    $profile = new V1_2Beta();

    expect($profile->prepareRequest('agreement.create', ['payerReference' => '01700000000']))
        ->toBe(['payerReference' => '01700000000', 'mode' => '0000'])

        ->and($profile->prepareRequest('agreementPayment.create', ['agreementId' => 'AG1', 'amount' => '100']))
        ->toBe(['agreementID' => 'AG1', 'amount' => '100', 'mode' => '0001'])

        // Payment without an agreement uses the checkout-URL mode.
        ->and($profile->prepareRequest('payment.create', ['amount' => '100']))
        ->toBe(['amount' => '100', 'mode' => '0011'])

        // Non-create endpoints are unaffected.
        ->and($profile->prepareRequest('payment.execute', ['paymentId' => 'TR1']))
        ->toBe(['paymentID' => 'TR1']);
});

it('supports endpoint path overrides', function () {
    $profile = new V2(['payment.create' => 'payment/create2']);

    expect($profile->url('payment.create'))->toBe('/v2/tokenized-checkout/payment/create2')
        ->and($profile->url('payment.execute'))->toBe('/v2/tokenized-checkout/payment/execute');
});

it('registers and resolves custom version profiles', function () {
    $profile = new class extends AbstractVersionProfile
    {
        public function name(): string
        {
            return 'v3';
        }

        public function baseUri(): string
        {
            return '/v3/tokenized-checkout';
        }

        protected function defaultEndpoints(): array
        {
            return ['payment.create' => 'payment/create'];
        }
    };

    $registry = new VersionRegistry();
    $registry->register('v3', $profile);

    expect($registry->has('v3'))->toBeTrue()
        ->and($registry->resolve('v3')->url('payment.create'))->toBe('/v3/tokenized-checkout/payment/create');
});

it('throws for unknown versions and endpoints', function (callable $fn, string $message) {
    expect($fn)->toThrow(BkashException::class, $message);
})->with([
    'unknown version' => [
        fn () => (new VersionRegistry())->resolve('v99'),
        'Unknown bKash API version [v99]',
    ],
    'unknown endpoint' => [
        fn () => (new V2())->url('payment.magic'),
        'Unknown bKash endpoint [payment.magic]',
    ],
]);
