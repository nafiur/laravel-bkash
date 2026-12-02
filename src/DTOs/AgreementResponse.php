<?php

namespace Nafiur\Bkash\DTOs;

class AgreementResponse
{
    public function __construct(public readonly array $raw) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function paymentId(): ?string
    {
        return $this->raw['paymentId'] ?? $this->raw['paymentID'] ?? null;
    }

    public function agreementId(): ?string
    {
        return $this->raw['agreementId'] ?? $this->raw['agreementID'] ?? null;
    }

    public function agreementStatus(): ?string
    {
        return $this->raw['agreementStatus'] ?? null;
    }

    public function payerReference(): ?string
    {
        return $this->raw['payerReference'] ?? null;
    }

    public function payerAccount(): ?string
    {
        return $this->raw['payerAccount'] ?? $this->raw['customerMsisdn'] ?? null;
    }

    public function agreementExecuteTime(): ?string
    {
        return $this->raw['agreementExecuteTime'] ?? null;
    }

    public function bkashUrl(): ?string
    {
        return $this->raw['bkashURL'] ?? null;
    }

    public function isInitiated(): bool
    {
        return strtolower((string) $this->agreementStatus()) === 'initiated';
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->agreementStatus()) === 'completed';
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
