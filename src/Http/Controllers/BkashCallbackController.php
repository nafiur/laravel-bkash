<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Nafiur\Bkash\Events\PaymentExecuted;
use Nafiur\Bkash\Facades\Bkash;

class BkashCallbackController extends Controller
{
    public function callback(Request $request)
    {
        $paymentId = $request->query('paymentID') ?? $request->query('paymentId');
        $status = strtolower((string) $request->query('status', ''));

        if (! $paymentId) {
            return redirect('/')->with('bkash_error', 'Missing payment ID.');
        }

        if ($status !== 'success') {
            return redirect('/')->with('bkash_error', 'Payment ' . ($status ?: 'failed') . '.')->with('bkash_payment_id', $paymentId);
        }

        $payment = Bkash::payment()->executeSafely($paymentId);
        event(new PaymentExecuted($payment));

        return redirect('/')->with('bkash_payment', $payment->toArray());
    }
}
