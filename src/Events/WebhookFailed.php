<?php

namespace Nafiur\Bkash\Events;

/**
 * Dispatched when a webhook notification fails signature verification
 * or is rejected. Listen to alert on possible tampering or
 * misconfiguration.
 */
class WebhookFailed
{
    public function __construct(
        public readonly string $reason,
        public readonly array $envelope,
    ) {}
}
