<?php

use Illuminate\Support\Facades\Route;
use Nafiur\Bkash\Http\Controllers\BkashCallbackController;

Route::group([
    'prefix' => config('bkash.routes.prefix', 'bkash'),
    'middleware' => config('bkash.routes.middleware', ['web']),
], function () {
    Route::get('/callback', [BkashCallbackController::class, 'callback'])->name('bkash.callback');
});
