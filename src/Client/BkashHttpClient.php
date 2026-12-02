<?php

namespace Nafiur\Bkash\Client;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Nafiur\Bkash\Exceptions\BkashException;

class BkashHttpClient
{
    /**
     * Fields never written to logs, in any casing.
     */
    protected const SECRET_FIELDS = ['app_secret', 'password', 'id_token', 'refresh_token'];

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
        $correlationId = (string) Str::uuid();

        $response = $this->request()->post($url, $wirePayload);

        if ($response->status() === 401) {
            $this->tokenManager->forget();
            $response = $this->request()->post($url, $wirePayload);
        }

        $this->logRequest($logicalEndpoint, $correlationId, $wirePayload, $response);

        $data = $response->json();
        if (! is_array($data)) {
            throw new $exceptionClass('Invalid JSON response from bKash API.', $response->status(), 'INVALID_RESPONSE', [
                'body' => $response->body(),
                'correlation_id' => $correlationId,
            ]);
        }

        if ($response->failed() || $this->hasError($data)) {
            $this->throwError($data, $response, $exceptionClass, $logicalEndpoint, $correlationId);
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

    protected function throwError(array $data, Response $response, string $exceptionClass, string $logicalEndpoint, ?string $correlationId = null): never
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
            [
                'endpoint' => $logicalEndpoint,
                'account' => $this->account,
                'version' => $this->profile->name(),
                'correlation_id' => $correlationId,
            ]
        );
    }

    /**
     * Write a redacted debug log line for every API call when logging is
     * enabled. Secrets never reach the log; each call carries a
     * correlation id that also shows up in thrown exceptions.
     */
    protected function logRequest(string $logicalEndpoint, string $correlationId, array $payload, Response $response): void
    {
        if (! ($this->config['logging']['enabled'] ?? false)) {
            return;
        }

        Log::channel($this->config['logging']['channel'] ?? null)->debug('bkash api request', [
            'endpoint' => $logicalEndpoint,
            'account' => $this->account,
            'version' => $this->profile->name(),
            'correlation_id' => $correlationId,
            'status' => $response->status(),
            'payload' => $this->redact($payload),
        ]);
    }

    protected function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->redact($value);
            } elseif (in_array(strtolower((string) $key), self::SECRET_FIELDS, true)) {
                $payload[$key] = '[redacted]';
            }
        }

        return $payload;
    }

    protected function baseUrl(): string
    {
        $sandbox = (bool) ($this->config['sandbox'] ?? true);

        return $sandbox
            ? rtrim((string) $this->config['urls']['sandbox'], '/')
            : rtrim((string) $this->config['urls']['production'], '/');
    }
}
