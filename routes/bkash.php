<?php

use Illuminate\Support\Facades\Route;
use Nafiur\Bkash\Http\Controllers\BkashCallbackController;
use Nafiur\Bkash\Http\Controllers\BkashWebhookController;

Route::group([
    'prefix' => config('bkash.routes.prefix', 'bkash'),
    'middleware' => config('bkash.routes.middleware', ['web']),
], function () {
    Route::get('/callback', [BkashCallbackController::class, 'callback'])->name('bkash.callback');
});

// Webhook notifications come from bKash's SNS topic, not from a browser
// session, so the route is registered without the `web` group (no CSRF).
// Signature verification happens inside the controller, which also returns
// 404 unless webhooks are enabled.
Route::post(
    '/' . config('bkash.routes.prefix', 'bkash') . '/webhook',
    [BkashWebhookController::class, '__invoke']
)->name('bkash.webhook');
