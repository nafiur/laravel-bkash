<?php

namespace Nafiur\Bkash\Client;

use Nafiur\Bkash\Exceptions\BkashException;

/**
 * Resolves version profiles by name and allows registering custom ones,
 * so future bKash API versions can be supported without touching the client.
 */
class VersionRegistry
{
    protected array $profiles = [];

    public function __construct(protected array $config = [])
    {
        $this->registerDefaults();

        foreach ((array) ($config['versions'] ?? []) as $name => $profile) {
            $this->register($name, $profile);
        }
    }

    public static function defaults(): array
    {
        return [
            'v2' => Versions\V2::class,
            'v1' => Versions\V1_2Beta::class,
            'v1.2.0-beta' => Versions\V1_2Beta::class,
        ];
    }

    public function registerDefaults(): static
    {
        foreach (static::defaults() as $name => $profile) {
            $this->register($name, $profile);
        }

        return $this;
    }

    public function register(string $name, VersionProfile|string $profile): static
    {
        $this->profiles[$name] = $profile;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->profiles[$name]);
    }

    public function registered(): array
    {
        return array_keys($this->profiles);
    }

    public function resolve(string $name, array $endpointOverrides = []): VersionProfile
    {
        if (! isset($this->profiles[$name])) {
            throw new BkashException(
                "Unknown bKash API version [{$name}]. Registered versions: " . implode(', ', $this->registered()) . '.',
                0,
                'UNKNOWN_VERSION',
                ['version' => $name]
            );
        }

        $profile = $this->profiles[$name];

        if (is_string($profile) && is_a($profile, AbstractVersionProfile::class, true)) {
            return new $profile($endpointOverrides);
        }

        if (is_string($profile)) {
            return new $profile();
        }

        return $profile;
    }
}
