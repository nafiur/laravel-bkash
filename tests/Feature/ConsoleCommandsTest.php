<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

it('passes health check with a configured account and makes no API calls', function () {
    Http::fake();

    $this->artisan('bkash:health')->assertSuccessful();

    Http::assertNothingSent();
});

it('fails health check when a credential is missing', function () {
    config(['bkash.accounts.default.app_key' => '']);

    $this->artisan('bkash:health')->assertFailed();
});

it('fails health check for an unknown account', function () {
    $this->artisan('bkash:health', ['--account' => 'missing'])->assertFailed();
});

it('requests a live token with --live', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
    ]);

    $this->artisan('bkash:health', ['--live' => true])->assertSuccessful();

    Http::assertSent(fn ($request) => Str::contains($request->url(), 'grant-token'));
});

it('fails the live token check when bKash rejects the credentials', function () {
    Http::fake([
        '*grant-token' => Http::response([
            'statusCode' => '1001',
            'statusMessage' => 'Invalid app credentials',
        ], 401),
    ]);

    $this->artisan('bkash:health', ['--live' => true])->assertFailed();

    Http::assertSent(fn ($request) => Str::contains($request->url(), 'grant-token'));
});
