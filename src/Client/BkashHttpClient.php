<?php

namespace Nafiur\Bkash\Client;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Nafiur\Bkash\Exceptions\BkashException;
use Nafiur\Bkash\Models\BkashRequestLog;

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
        $startedAt = microtime(true);

        $response = $this->request($logicalEndpoint)->post($url, $wirePayload);

        if ($response->status() === 401) {
            $this->tokenManager->forget();
            $response = $this->request($logicalEndpoint)->post($url, $wirePayload);
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $data = null;

        try {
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

            $result = $this->profile->translateResponse($data);
            $this->recordCall($logicalEndpoint, $correlationId, $wirePayload, $response, $durationMs, false, $data, null);

            return $result;
        } catch (\Throwable $e) {
            $this->recordCall($logicalEndpoint, $correlationId, $wirePayload, $response, $durationMs, true, is_array($data) ? $data : null, $e->getMessage());

            throw $e;
        }
    }

    protected function request(?string $logicalEndpoint = null): PendingRequest
    {
        $credentials = $this->config['accounts'][$this->account] ?? [];
        $token = $this->tokenManager->getToken();
        $http = $this->config['http'] ?? [];
        $retry = max(1, (int) ($http['retry'] ?? 2));
        $sleepMs = max(0, (int) ($http['retry_sleep_ms'] ?? 200));

        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($http['timeout'] ?? 30))
            // Retry ONLY connection failures, and ONLY safe endpoints.
            // Money-movement calls (create/execute/capture/void/agreement/
            // refund) are never blind-retried; executeSafely queries instead.
            ->retry(
                $retry,
                $sleepMs,
                fn ($exception) => $exception instanceof ConnectionException && $this->isRetryable($logicalEndpoint),
                throw: false
            )
            ->withHeaders([
                'Authorization' => $token,
                'X-App-Key' => $credentials['app_key'] ?? '',
            ]);
    }

    protected function isRetryable(?string $logicalEndpoint): bool
    {
        $noRetry = ['payment.create', 'payment.execute', 'payment.capture', 'payment.void',
            'agreement.create', 'agreement.execute', 'agreement.cancel',
            'agreementPayment.create', 'agreementPayment.execute', 'refund.create'];

        return $logicalEndpoint !== null && ! in_array($logicalEndpoint, $noRetry, true);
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
     * Record one API call: a redacted debug line on the log channel
     * (when logging.enabled) plus an optional `bkash_logs` table row
     * (when logging.database). Secrets never reach either sink, each
     * call carries a correlation id that also shows up in thrown
     * exceptions, and logging can never break payment handling.
     */
    protected function recordCall(string $logicalEndpoint, string $correlationId, array $payload, Response $response, int $durationMs, bool $failed, ?array $responseData, ?string $error): void
    {
        $safeRequest = $this->redact($payload);
        $safeResponse = $responseData === null ? null : $this->redact($responseData);

        if ($this->config['logging']['enabled'] ?? false) {
            Log::channel($this->config['logging']['channel'] ?? null)->debug('bkash api request', [
                'endpoint' => $logicalEndpoint,
                'account' => $this->account,
                'version' => $this->profile->name(),
                'correlation_id' => $correlationId,
                'status' => $response->status(),
                'payload' => $safeRequest,
            ]);
        }

        if ($this->config['logging']['database'] ?? false) {
            try {
                BkashRequestLog::create([
                    'endpoint' => $logicalEndpoint,
                    'account' => $this->account,
                    'version' => $this->profile->name(),
                    'correlation_id' => $correlationId,
                    'http_status' => $response->status(),
                    'duration_ms' => $durationMs,
                    'request' => $safeRequest,
                    'response' => $safeResponse,
                    'error' => $error === null ? null : mb_substr($error, 0, 500),
                    'failed' => $failed,
                ]);
            } catch (\Throwable) {
                // Logging to the database must never break payments.
            }
        }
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
