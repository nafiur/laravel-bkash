<?php

namespace Nafiur\Bkash\Client;

use Nafiur\Bkash\Exceptions\BkashException;

abstract class AbstractVersionProfile implements VersionProfile
{
    public function __construct(protected array $endpointOverrides = []) {}

    abstract protected function defaultEndpoints(): array;

    public function requestKeyMap(): array
    {
        return [];
    }

    public function responseKeyMap(): array
    {
        return [];
    }

    public function endpoints(): array
    {
        return array_merge($this->defaultEndpoints(), $this->endpointOverrides);
    }

    /**
     * Build the full request path for a logical endpoint key.
     */
    public function url(string $logical): string
    {
        $endpoints = $this->endpoints();

        if (! isset($endpoints[$logical])) {
            throw new BkashException(
                "Unknown bKash endpoint [{$logical}] for version [{$this->name()}].",
                0,
                'UNKNOWN_ENDPOINT',
                ['endpoint' => $logical, 'version' => $this->name()]
            );
        }

        return rtrim($this->baseUri(), '/') . '/' . ltrim((string) $endpoints[$logical], '/');
    }

    /**
     * Translate canonical (v2 style) payload keys into wire keys for this version.
     */
    public function translateRequest(array $payload): array
    {
        $map = $this->requestKeyMap();

        $translated = [];
        foreach ($payload as $key => $value) {
            $translated[$map[$key] ?? $key] = $value;
        }

        return $translated;
    }

    /**
     * Translate wire response keys into canonical (v2 style) keys.
     */
    public function translateResponse(array $data): array
    {
        $map = $this->responseKeyMap();

        $translated = [];
        foreach ($data as $key => $value) {
            $translated[$map[$key] ?? $key] = $value;
        }

        return $translated;
    }

    /**
     * Endpoint-aware request shaping. The default applies the key map;
     * profiles may override to inject version-specific body fields
     * (e.g. the legacy `mode` discriminator).
     */
    public function prepareRequest(string $logicalEndpoint, array $payload): array
    {
        return $this->translateRequest($payload);
    }
}
