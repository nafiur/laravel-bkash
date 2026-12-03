<?php

namespace Nafiur\Bkash;

use Nafiur\Bkash\Client\BkashHttpClient;
use Nafiur\Bkash\Client\TokenManager;
use Nafiur\Bkash\Client\VersionProfile;
use Nafiur\Bkash\Client\VersionRegistry;
use Nafiur\Bkash\Exceptions\BkashException;
use Nafiur\Bkash\Services\AgreementService;
use Nafiur\Bkash\Services\DynamicChargingService;
use Nafiur\Bkash\Services\PaymentLinkService;
use Nafiur\Bkash\Services\PaymentService;
use Nafiur\Bkash\Services\RecurringPaymentService;
use Nafiur\Bkash\Services\RefundService;

class BkashManager
{
    protected VersionRegistry $registry;

    protected string $account;

    protected ?string $forcedVersion = null;

    protected ?array $runtimeCredentials = null;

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
        $clone->runtimeCredentials = null;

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
     * Supply credentials at runtime instead of from config — useful for
     * multi-tenant apps where each tenant has its own bKash merchant account.
     *
     * The token cache is namespaced per credential set, so tenants never
     * share tokens.
     *
     * Bkash::withCredentials([
     *     'app_key' => ..., 'app_secret' => ...,
     *     'username' => ..., 'password' => ...,
     * ])->payment()->create([...]);
     */
    public function withCredentials(array $credentials): static
    {
        $clone = clone $this;
        $clone->runtimeCredentials = $credentials;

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
        $this->ensureFeature('payments');

        return new PaymentService($this->client(), $this->config, $this->account);
    }

    public function agreement(): AgreementService
    {
        $this->ensureFeature('agreements');

        return new AgreementService($this->client(), $this->config, $this->account);
    }

    public function refund(): RefundService
    {
        $this->ensureFeature('refunds');

        return new RefundService($this->client(), $this->config, $this->account);
    }

    /**
     * Payment Links. The `bkash.payment_links.enabled` flag controls
     * the package's pay routes + pay page; this factory always returns
     * the service.
     */
    public function paymentLink(): PaymentLinkService
    {
        return new PaymentLinkService($this->config);
    }

    public function dynamicCharging(): DynamicChargingService
    {
        $this->ensureFeature('dynamic_charging');

        return new DynamicChargingService($this->payment());
    }

    public function recurring(): RecurringPaymentService
    {
        $this->ensureFeature('recurring');

        return new RecurringPaymentService($this->agreement());
    }

    /**
     * Throw when a feature is explicitly disabled in bkash.features.
     */
    protected function ensureFeature(string $name, bool $default = true): void
    {
        if (! ($this->config['features'][$name] ?? $default)) {
            throw new BkashException(
                "bKash feature [{$name}] is disabled.",
                0,
                'FEATURE_DISABLED',
                ['feature' => $name]
            );
        }
    }

    protected function profile(): VersionProfile
    {
        $accountConfig = $this->config['accounts'][$this->account] ?? [];

        $name = $this->forcedVersion
            ?? $accountConfig['api_version']
            ?? $this->config['api_version']
            ?? 'v2';

        $overrides = array_merge(
            (array) ($this->config['endpoint_overrides'] ?? []),
            (array) ($accountConfig['endpoint_overrides'] ?? []),
        );

        return $this->registry->resolve($name, $overrides);
    }

    protected function client(): BkashHttpClient
    {
        $profile = $this->profile();
        $config = $this->config;

        if ($this->runtimeCredentials !== null) {
            $config = $this->configWithRuntimeCredentials();
        }

        return new BkashHttpClient(
            $config,
            new TokenManager($config, $this->account, $profile),
            $this->account,
            $profile
        );
    }

    /**
     * Merge runtime credentials into a private config copy with an
     * isolated token-cache namespace, so multi-tenant credentials never
     * share tokens with each other or with configured accounts.
     */
    protected function configWithRuntimeCredentials(): array
    {
        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (empty($this->runtimeCredentials[$key])) {
                throw new \InvalidArgumentException("bKash runtime credential [{$key}] is required.");
            }
        }

        $config = $this->config;
        $config['accounts'] = $config['accounts'] ?? [];
        $config['accounts'][$this->account] = $this->runtimeCredentials;
        $config['cache'] = $config['cache'] ?? [];
        $config['cache']['prefix'] = ($config['cache']['prefix'] ?? 'bkash_token_')
            .hash('sha256', implode('|', array_values($this->runtimeCredentials))).'_';

        return $config;
    }
}
