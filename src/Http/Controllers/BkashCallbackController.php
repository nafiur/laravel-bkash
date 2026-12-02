<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Nafiur\Bkash\Events\PaymentExecuted;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Models\BkashPayment;

class BkashCallbackController extends Controller
{
    public function callback(Request $request)
    {
        $paymentId = $request->query('paymentID') ?? $request->query('paymentId');
        $status = strtolower((string) $request->query('status', ''));

        if (! $paymentId) {
            return redirect($this->failedTarget())->with('bkash_error', 'Missing payment ID.');
        }

        if ($status !== 'success') {
            return redirect($this->failedTarget())->with('bkash_error', 'Payment '.($status ?: 'failed').'.')->with('bkash_payment_id', $paymentId);
        }

        $payment = Bkash::payment()->executeSafely($paymentId);

        if (config('bkash.features.persist_payments', false)) {
            BkashPayment::record($payment, (string) config('bkash.default', 'default'));
        }

        event(new PaymentExecuted($payment));

        return redirect($this->successTarget())->with('bkash_payment', $payment->toArray());
    }

    protected function successTarget(): string
    {
        return (string) (config('bkash.routes.callback_redirect') ?? '/');
    }

    protected function failedTarget(): string
    {
        return (string) (config('bkash.routes.callback_redirect_failed')
            ?? config('bkash.routes.callback_redirect')
            ?? '/');
    }
}
