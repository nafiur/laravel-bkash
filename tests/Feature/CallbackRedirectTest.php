<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\Events\PaymentExecuted;

it('redirects to / by default after callback', function () {
    Event::fake([PaymentExecuted::class]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(completedPayment()),
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=success')->assertRedirect('/');
});

it('redirects to a configured target after callback', function () {
    Event::fake([PaymentExecuted::class]);
    config(['bkash.routes.callback_redirect' => '/thanks']);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(completedPayment()),
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=success')
        ->assertRedirect('/thanks');
});

it('redirects failures to the configured failure target', function () {
    config([
        'bkash.routes.callback_redirect' => '/thanks',
        'bkash.routes.callback_redirect_failed' => '/payment-failed',
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=cancelled')
        ->assertRedirect('/payment-failed');
});

it('falls back to callback_redirect when no failure target is set', function () {
    config(['bkash.routes.callback_redirect' => '/thanks']);

    $this->get('/bkash/callback?paymentId=TR001&status=cancelled')
        ->assertRedirect('/thanks');
});

it('keeps flashing payment data to the redirect target', function () {
    Event::fake([PaymentExecuted::class]);
    config(['bkash.routes.callback_redirect' => '/thanks']);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(completedPayment()),
    ]);

    $this->get('/bkash/callback?paymentId=TR001&status=success')
        ->assertRedirect('/thanks')
        ->assertSessionHas('bkash_payment');
});
