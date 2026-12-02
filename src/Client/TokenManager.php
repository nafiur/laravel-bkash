<?php

namespace Nafiur\Bkash\Client;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\Exceptions\BkashAuthException;

class TokenManager
{
    public function __construct(
        protected array $config,
        protected string $account = 'default',
        protected ?VersionProfile $profile = null,
    ) {
        $this->profile ??= (new VersionRegistry($config))
            ->resolve((string) ($config['api_version'] ?? 'v2'));
    }

    public function getToken(): string
    {
        $cacheKey = $this->cacheKey('id_token');
        $store = Cache::store($this->cacheStore());

        if ($cached = $store->get($cacheKey)) {
            return $cached;
        }

        // The underlying store provides locks (the Repository forwards
        // via __call, which hides the type from static analysis).
        $lockStore = $store->getStore();

        $lock = $lockStore instanceof LockProvider
            ? $lockStore->lock($this->cacheKey('lock'), 10)
            : null;

        try {
            $lock?->block(10);

            if ($cached = $store->get($cacheKey)) {
                return $cached;
            }

            $refreshToken = $store->get($this->cacheKey('refresh_token'));
            if ($refreshToken) {
                try {
                    return $this->refresh($refreshToken);
                } catch (BkashAuthException) {
                    // Fall through to a fresh grant.
                }
            }

            return $this->grant();
        } finally {
            $lock?->release();
        }
    }

    public function grant(): string
    {
        $this->guardRateLimit();
        $credentials = $this->credentials();

        $response = Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['http']['timeout'] ?? 30))
            ->withHeaders([
                'username' => $credentials['username'],
                'password' => $credentials['password'],
            ])
            ->post($this->profile->url('token.grant'), [
                'app_key' => $credentials['app_key'],
                'app_secret' => $credentials['app_secret'],
            ]);

        return $this->storeTokenResponse(
            $this->profile->translateResponse($response->json() ?? []),
            $response->successful()
        );
    }

    public function refresh(string $refreshToken): string
    {
        $this->guardRateLimit();
        $credentials = $this->credentials();

        $response = Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['http']['timeout'] ?? 30))
            ->withHeaders([
                'username' => $credentials['username'],
                'password' => $credentials['password'],
            ])
            ->post($this->profile->url('token.refresh'), [
                'app_key' => $credentials['app_key'],
                'app_secret' => $credentials['app_secret'],
                'refresh_token' => $refreshToken,
            ]);

        return $this->storeTokenResponse(
            $this->profile->translateResponse($response->json() ?? []),
            $response->successful()
        );
    }

    public function forget(): void
    {
        $store = Cache::store($this->cacheStore());
        $store->forget($this->cacheKey('id_token'));
        $store->forget($this->cacheKey('refresh_token'));
    }

    protected function storeTokenResponse(array $data, bool $successful): string
    {
        $idToken = $data['id_token'] ?? null;
        if (! $successful || ! $idToken) {
            throw new BkashAuthException(
                $data['statusMessage'] ?? $data['errorMessageEn'] ?? $data['message'] ?? 'Failed to obtain bKash token',
                (int) ($data['statusCode'] ?? $data['externalCode'] ?? 0),
                (string) ($data['statusCode'] ?? $data['externalCode'] ?? ''),
                $data
            );
        }

        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $buffer = (int) ($this->config['cache']['ttl_buffer_seconds'] ?? 300);
        $ttl = max(60, $expiresIn - $buffer);

        $store = Cache::store($this->cacheStore());
        $store->put($this->cacheKey('id_token'), $idToken, now()->addSeconds($ttl));

        if (! empty($data['refresh_token'])) {
            $store->put($this->cacheKey('refresh_token'), $data['refresh_token'], now()->addDays(28));
        }

        return $idToken;
    }

    /**
     * bKash allows a maximum of 2 grant/refresh calls per hour.
     */
    protected function guardRateLimit(): void
    {
        $key = $this->cacheKey('grant_calls');
        $store = Cache::store($this->cacheStore());

        if (! $store->has($key)) {
            $store->put($key, 0, now()->addHour());
        }

        $count = (int) $store->get($key, 0);
        if ($count >= 2) {
            throw new BkashAuthException(
                'bKash token grant/refresh rate limit exceeded (max 2/hour).',
                429,
                'RATE_LIMIT',
                ['account' => $this->account]
            );
        }

        $store->put($key, $count + 1, now()->addHour());
    }

    protected function credentials(): array
    {
        $credentials = $this->config['accounts'][$this->account] ?? null;
        if (! is_array($credentials)) {
            throw new BkashAuthException("bKash account [{$this->account}] is not configured.", 0, 'CONFIG', [
                'account' => $this->account,
            ]);
        }

        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (empty($credentials[$key])) {
                throw new BkashAuthException("bKash credential [{$key}] is missing for account [{$this->account}].", 0, 'CONFIG', [
                    'account' => $this->account,
                    'key' => $key,
                ]);
            }
        }

        return $credentials;
    }

    protected function baseUrl(): string
    {
        $sandbox = (bool) ($this->config['sandbox'] ?? true);

        return $sandbox
            ? rtrim((string) $this->config['urls']['sandbox'], '/')
            : rtrim((string) $this->config['urls']['production'], '/');
    }

    protected function cacheKey(string $suffix): string
    {
        $prefix = (string) ($this->config['cache']['prefix'] ?? 'bkash_token_');
        $env = ($this->config['sandbox'] ?? true) ? 'sandbox' : 'production';

        return "{$prefix}{$this->account}_{$env}_{$suffix}";
    }

    protected function cacheStore(): ?string
    {
        return $this->config['cache']['store'] ?? null;
    }
}
