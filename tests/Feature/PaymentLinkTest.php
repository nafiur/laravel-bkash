<?php

use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\Facades\Bkash;

it('creates a signed payment link url', function () {
    $url = Bkash::paymentLink()->create([
        'amount' => 500,
        'invoice' => 'INV-100',
        'name' => 'Test Customer',
    ]);

    expect($url)->toContain('/bkash/link/')
        ->and($url)->toContain('signature=');
});

it('requires amount and invoice for a link', function () {
    expect(fn () => Bkash::paymentLink()->create(['amount' => 100]))
        ->toThrow(InvalidArgumentException::class, 'invoice');
});

it('shows the pay page for a valid link', function () {
    config(['bkash.payment_links.enabled' => true]);

    $url = Bkash::paymentLink()->create(['amount' => 500, 'invoice' => 'INV-100']);

    $this->get($url)
        ->assertOk()
        ->assertSee('INV-100')
        ->assertSee('Pay with bKash');
});

it('starts a payment when the link is confirmed', function () {
    config(['bkash.payment_links.enabled' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'bkashURL' => 'https://sandbox.bkash.com/redirect',
        ]),
    ]);

    $url = Bkash::paymentLink()->create(['amount' => 500, 'invoice' => 'INV-100']);

    $this->post($url, [])
        ->assertRedirect('https://sandbox.bkash.com/redirect');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/payment/create'));
});

it('rejects an expired link', function () {
    config(['bkash.payment_links.enabled' => true]);

    $url = Bkash::paymentLink()->create([
        'amount' => 500,
        'invoice' => 'INV-100',
        'expires_at' => now()->subMinute(),
    ]);

    $this->get($url)->assertStatus(410);
});

it('404s the pay page when links are disabled', function () {
    $url = Bkash::paymentLink()->create(['amount' => 500, 'invoice' => 'INV-100']);

    $this->get($url)->assertNotFound();
});
