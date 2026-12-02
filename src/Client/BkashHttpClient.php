<?php

namespace Nafiur\Bkash\Client;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\Exceptions\BkashException;

class BkashHttpClient
{
    public function __construct(
        protected array $config,
        protected TokenManager $tokenManager,
        protected string $account = 'default',
        protected ?VersionProfile $profile = null,
    ) {
        $this->profile ??= (new VersionRegistry($config))
            ->resolve((string) ($config['api_version'] ?? 'v2'));
    }

    /**
     * Send a POST request to a logical endpoint key (version-agnostic).
     *
     * Payload keys are canonical (v2 style); the version profile translates
     * them to the wire format, and the response is translated back.
     */
    public function post(string $logicalEndpoint, array $payload = [], ?string $exceptionClass = null): array
    {
        $exceptionClass ??= BkashException::class;
        $url = $this->profile->url($logicalEndpoint);
        $wirePayload = $this->profile->prepareRequest($logicalEndpoint, $payload);

        $response = $this->request()->post($url, $wirePayload);

        if ($response->status() === 401) {
            $this->tokenManager->forget();
            $response = $this->request()->post($url, $wirePayload);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new $exceptionClass('Invalid JSON response from bKash API.', $response->status(), 'INVALID_RESPONSE', [
                'body' => $response->body(),
            ]);
        }

        if ($response->failed() || $this->hasError($data)) {
            $this->throwError($data, $response, $exceptionClass, $logicalEndpoint);
        }

        return $this->profile->translateResponse($data);
    }

    protected function request(): PendingRequest
    {
        $credentials = $this->config['accounts'][$this->account] ?? [];
        $token = $this->tokenManager->getToken();

        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['http']['timeout'] ?? 30))
            ->withHeaders([
                'Authorization' => $token,
                'X-App-Key' => $credentials['app_key'] ?? '',
            ]);
    }

    protected function hasError(array $data): bool
    {
        $statusCode = (string) ($data['statusCode'] ?? '');
        if ($statusCode !== '') {
            return $statusCode !== '0000';
        }

        return isset($data['errorCode']) || isset($data['externalCode']);
    }

    protected function throwError(array $data, Response $response, string $exceptionClass, string $logicalEndpoint): never
    {
        $message = $data['errorMessageEn']
            ?? $data['errorMessage']
            ?? $data['statusMessage']
            ?? $data['message']
            ?? 'bKash API request failed';

        $code = $data['externalCode'] ?? $data['errorCode'] ?? $data['statusCode'] ?? $response->status();

        throw new $exceptionClass(
            $message,
            is_numeric($code) ? (int) $code : 0,
            is_scalar($code) ? (string) $code : null,
            $data,
            ['endpoint' => $logicalEndpoint, 'account' => $this->account, 'version' => $this->profile->name()]
        );
    }

    protected function baseUrl(): string
    {
        $sandbox = (bool) ($this->config['sandbox'] ?? true);

        return $sandbox
            ? rtrim((string) $this->config['urls']['sandbox'], '/')
            : rtrim((string) $this->config['urls']['production'], '/');
    }
}
