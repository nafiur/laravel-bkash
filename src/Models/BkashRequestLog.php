<?php

namespace Nafiur\Bkash\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Database audit record of one bKash API call.
 *
 * Written when `bkash.logging.database` (BKASH_LOG_DATABASE) is enabled.
 * Request/response payloads are stored with secrets redacted; credentials
 * never reach this table. Logging never interferes with payment handling.
 *
 * @property string $endpoint
 * @property string|null $correlation_id
 * @property bool $failed
 *
 * @method static \Illuminate\Database\Eloquent\Builder where(...$args)
 * @method static self create(array $attributes = [])
 */
class BkashRequestLog extends Model
{
    protected $table = 'bkash_logs';

    protected $fillable = [
        'endpoint',
        'account',
        'version',
        'correlation_id',
        'http_status',
        'duration_ms',
        'request',
        'response',
        'error',
        'failed',
    ];

    protected $casts = [
        'request' => 'array',
        'response' => 'array',
        'failed' => 'bool',
    ];
}
