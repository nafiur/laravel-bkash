<?php

namespace Nafiur\Bkash\DTOs;

class PaymentResponse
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

    public function trxId(): ?string
    {
        return $this->raw['trxId'] ?? $this->raw['trxID'] ?? null;
    }

    public function transactionStatus(): ?string
    {
        return $this->raw['transactionStatus'] ?? null;
    }

    /**
     * Alias for transactionStatus().
     */
    public function status(): ?string
    {
        return $this->transactionStatus();
    }

    public function bkashUrl(): ?string
    {
        return $this->raw['bkashURL'] ?? null;
    }

    public function amount(): ?string
    {
        return isset($this->raw['amount']) ? (string) $this->raw['amount'] : null;
    }

    public function merchantInvoiceNumber(): ?string
    {
        return $this->raw['merchantInvoiceNumber'] ?? $this->raw['merchantInvoice'] ?? null;
    }

    public function isCompleted(): bool
    {
        return strtolower((string) $this->transactionStatus()) === 'completed';
    }

    public function isInitiated(): bool
    {
        return strtolower((string) $this->transactionStatus()) === 'initiated';
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
