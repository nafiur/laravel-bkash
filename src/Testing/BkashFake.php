<?php

namespace Nafiur\Bkash\Testing;

use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\Exceptions\BkashException;
use PHPUnit\Framework\Assert;

/**
 * Test double for Bkash::fake().
 *
 * Real services (validation, guards, events, safe execution) keep running;
 * only the HTTP transport is replaced with canned responses.
 *
 *     $fake = Bkash::fake();
 *
 *     Bkash::payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
 *     Bkash::payment()->executeSafely('TRFAKE0001');
 *
 *     $fake->assertCalled('payment.create');
 *     $fake->assertExecuted('TRFAKE0001');
 *
 *     // Rich scenarios:
 *     Bkash::fake()->failWith('payment.execute', '2003', 'Insufficient Balance');
 */
class BkashFake extends BkashManager
{
    public array $calls = [];

    protected array $fakeResponses = [];

    protected array $fakeFailures = [];

    /**
     * The fake ignores account/version switching so call recording
     * always lands on the same instance.
     */
    public function account(string $account): static
    {
        return $this;
    }

    public function version(?string $version): static
    {
        return $this;
    }

    /**
     * Override the success response for a logical endpoint.
     */
    public function withResponse(string $logicalEndpoint, array $response): static
    {
        $this->fakeResponses[$logicalEndpoint] = $response;

        return $this;
    }

    /**
     * Make a logical endpoint throw, e.g.
     * Bkash::fake()->failWith('payment.execute', '2003', 'Insufficient Balance').
     */
    public function failWith(
        string $logicalEndpoint,
        ?string $errorCode = null,
        string $message = 'bKash fake error',
        string $exceptionClass = BkashException::class,
    ): static {
        $this->fakeFailures[$logicalEndpoint] = [
            'exception' => $exceptionClass,
            'errorCode' => $errorCode,
            'message' => $message,
        ];

        return $this;
    }

    public function assertCalled(string $logicalEndpoint, int $times = 1): void
    {
        $actual = count(array_filter(
            $this->calls,
            fn (array $call) => $call['endpoint'] === $logicalEndpoint
        ));

        Assert::assertSame(
            $times,
            $actual,
            "Expected [{$logicalEndpoint}] to be called {$times} time(s), called {$actual} time(s)."
        );
    }

    public function assertNotCalled(string $logicalEndpoint): void
    {
        $this->assertCalled($logicalEndpoint, 0);
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame(
            [],
            array_map(fn (array $call) => $call['endpoint'], $this->calls),
            'Expected no bKash calls, got: '.implode(', ', array_map(fn (array $call) => $call['endpoint'], $this->calls)) ?: 'none'
        );
    }

    public function assertExecuted(string $paymentId): void
    {
        Assert::assertTrue(
            (bool) array_filter($this->calls, function (array $call) use ($paymentId) {
                return in_array($call['endpoint'], ['payment.execute', 'agreementPayment.execute'], true)
                    && ($call['payload']['paymentId'] ?? null) === $paymentId;
            }),
            "Expected payment [{$paymentId}] to be executed."
        );
    }

    protected function client(): BkashHttpClient
    {
        return new BkashFakeHttpClient($this->calls, $this->fakeResponses, $this->fakeFailures);
    }
}
