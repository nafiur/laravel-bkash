<?php

namespace Nafiur\Bkash\Events;

/**
 * Dispatched after a bKash webhook notification passes signature
 * verification and replay protection. $message is the decoded
 * transaction payload; $envelope is the raw SNS message.
 */
class WebhookReceived
{
    public function __construct(
        public readonly array $message,
        public readonly array $envelope,
    ) {}
}
