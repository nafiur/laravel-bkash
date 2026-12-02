<?php

namespace Nafiur\Bkash\Client;

interface VersionProfile
{
    /**
     * Short version name, e.g. "v2", "v1.2.0-beta".
     */
    public function name(): string;

    /**
     * Base URI path (without host), e.g. "/v2/tokenized-checkout".
     */
    public function baseUri(): string;

    /**
     * Map of logical endpoint keys to paths relative to the base URI.
     * e.g. ['payment.create' => 'payment/create']
     */
    public function endpoints(): array;

    /**
     * Canonical (v2 style) request keys => wire keys for this version.
     */
    public function requestKeyMap(): array;

    /**
     * Wire response keys => canonical (v2 style) keys for this version.
     */
    public function responseKeyMap(): array;

    /**
     * Shape the wire request body for a logical endpoint (key translation,
     * version-specific defaults like legacy `mode`, etc.).
     */
    public function prepareRequest(string $logicalEndpoint, array $payload): array;

    /**
     * Full URL for a logical endpoint key.
     */
    public function url(string $logicalEndpoint): string;

    /**
     * Translate a wire response body back to canonical (v2 style) keys.
     */
    public function translateResponse(array $response): array;
}
