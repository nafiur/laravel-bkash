<?php

namespace Nafiur\Bkash;

use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\Client\TokenManager;
use Nafiur\Bkash\Client\VersionProfile;
use Nafiur\Bkash\Client\VersionRegistry;
use Nafiur\Bkash\Services\AgreementService;
use Nafiur\Bkash\Services\PaymentLinkService;
use Nafiur\Bkash\Services\PaymentService;
use Nafiur\Bkash\Services\RefundService;

class BkashManager
{
    protected VersionRegistry $registry;

    protected string $account;

    protected ?string $forcedVersion = null;

    public function __construct(protected array $config)
    {
        $this->registry = new VersionRegistry($config);
        $this->account = (string) ($config['default'] ?? 'default');
    }

    public function account(string $account): static
    {
        $clone = clone $this;
        $clone->account = $account;
        $clone->forcedVersion = null;

        return $clone;
    }

    /**
     * Override the API version at runtime (e.g. Bkash::version('v3')).
     */
    public function version(?string $version): static
    {
        $clone = clone $this;
        $clone->forcedVersion = $version;

        return $clone;
    }

    /**
     * Register a custom version profile at runtime.
     */
    public function extend(string $name, VersionProfile|string $profile): static
    {
        $this->registry->register($name, $profile);

        return $this;
    }

    public function payment(): PaymentService
    {
        return new PaymentService($this->client(), $this->config, $this->account);
    }

    public function agreement(): AgreementService
    {
        return new AgreementService($this->client(), $this->config, $this->account);
    }

    public function refund(): RefundService
    {
        return new RefundService($this->client(), $this->config);
    }

    public function paymentLink(): PaymentLinkService
    {
        return new PaymentLinkService($this->config);
    }

    protected function profile(): VersionProfile
    {
        $accountConfig = $this->config['accounts'][$this->account] ?? [];

        $name = $this->forcedVersion
            ?? $accountConfig['api_version'] ?? null
            ?? $this->config['api_version'] ?? 'v2';

        $overrides = array_merge(
            (array) ($this->config['endpoint_overrides'] ?? []),
            (array) ($accountConfig['endpoint_overrides'] ?? []),
        );

        return $this->registry->resolve($name, $overrides);
    }

    protected function client(): BkashHttpClient
    {
        $profile = $this->profile();

        return new BkashHttpClient(
            $this->config,
            new TokenManager($this->config, $this->account, $profile),
            $this->account,
            $profile
        );
    }
}
