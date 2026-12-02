<?php

namespace Nafiur\Bkash\DTOs;

class RefundResponse
{
    public function __construct(public readonly array $raw) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function refundTrxId(): ?string
    {
        return $this->raw['refundTrxId'] ?? $this->raw['refundTrxID'] ?? null;
    }

    public function originalTrxId(): ?string
    {
        return $this->raw['originalTrxId'] ?? $this->raw['originalTrxID'] ?? null;
    }

    public function transactionStatus(): ?string
    {
        return $this->raw['refundTransactionStatus'] ?? $this->raw['transactionStatus'] ?? null;
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->transactionStatus()) === 'completed';
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
