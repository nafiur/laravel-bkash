<?php

namespace Nafiur\Bkash\Exceptions;

use Exception;

class BkashException extends Exception
{
    public function __construct(
        string $message = 'bKash API error',
        int $code = 0,
        protected ?string $errorCode = null,
        protected array $rawResponse = [],
        protected array $context = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function rawResponse(): array
    {
        return $this->rawResponse;
    }

    public function context(): array
    {
        return $this->context;
    }
}
