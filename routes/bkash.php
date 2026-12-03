<?php

use Illuminate\Support\Facades\Route;
use Nafiur\Bkash\Http\Controllers\BkashAdminController;
use Nafiur\Bkash\Http\Controllers\BkashCallbackController;
use Nafiur\Bkash\Http\Controllers\BkashWebhookController;
use Nafiur\Bkash\Http\Controllers\PaymentLinkController;

Route::group([
    'prefix' => config('bkash.routes.prefix', 'bkash'),
    'middleware' => config('bkash.routes.middleware', ['web']),
], function () {
    Route::get('/callback', [BkashCallbackController::class, 'callback'])->name('bkash.callback');

    // Signed payment link pages (opt-in; the controller 404s when disabled).
    Route::get('/link/{payload}', [PaymentLinkController::class, 'show'])->name('bkash.link.show');
    Route::post('/link/{payload}', [PaymentLinkController::class, 'pay'])->name('bkash.link.pay');
});

// Admin panel (opt-in, middleware-controlled). The controller 404s when
// disabled; access control lives in the configured middleware.
Route::group([
    'prefix' => config('bkash.routes.prefix', 'bkash').'/admin',
    'middleware' => config('bkash.admin.middleware', ['web', 'auth']),
], function () {
    Route::get('/', [BkashAdminController::class, 'index'])->name('bkash.admin.dashboard');
    Route::get('/payments', [BkashAdminController::class, 'payments'])->name('bkash.admin.payments');
    Route::get('/refunds', [BkashAdminController::class, 'refunds'])->name('bkash.admin.refunds');
    Route::post('/refunds', [BkashAdminController::class, 'storeRefund'])->name('bkash.admin.refunds.store');
    Route::get('/health', [BkashAdminController::class, 'health'])->name('bkash.admin.health');
    Route::post('/health/token', [BkashAdminController::class, 'testToken'])->name('bkash.admin.health.token');
    Route::get('/agreements', [BkashAdminController::class, 'agreements'])->name('bkash.admin.agreements');
    Route::post('/agreements/cancel', [BkashAdminController::class, 'cancelAgreement'])->name('bkash.admin.agreements.cancel');
    Route::get('/recurring', [BkashAdminController::class, 'recurring'])->name('bkash.admin.recurring');
    Route::post('/recurring/charge', [BkashAdminController::class, 'chargeRecurring'])->name('bkash.admin.recurring.charge');
    Route::get('/dynamic-charging', [BkashAdminController::class, 'dynamicCharging'])->name('bkash.admin.dynamic-charging');
    Route::post('/dynamic-charging', [BkashAdminController::class, 'storeDynamicCharging'])->name('bkash.admin.dynamic-charging.store');
    Route::get('/webhooks', [BkashAdminController::class, 'webhooks'])->name('bkash.admin.webhooks');
    Route::get('/logs', [BkashAdminController::class, 'logs'])->name('bkash.admin.logs');
});

// Webhook notifications come from bKash's SNS topic, not from a browser
// session, so the route is registered without the `web` group (no CSRF).
// Signature verification happens inside the controller, which also returns
// 404 unless webhooks are enabled.
Route::post(
    '/'.config('bkash.routes.prefix', 'bkash').'/webhook',
    [BkashWebhookController::class, '__invoke']
)->name('bkash.webhook');
