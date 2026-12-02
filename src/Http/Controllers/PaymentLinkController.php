<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\URL;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Services\PaymentLinkService;

/**
 * Shows a signed payment link page and starts the bKash payment
 * when the customer confirms. Links carry their own expiry via the
 * signed URL and are rejected after it passes.
 */
class PaymentLinkController extends Controller
{
    public function __construct(protected PaymentLinkService $links) {}

    public function show(Request $request, string $payload)
    {
        if (! config('bkash.payment_links.enabled', false)) {
            return response('Not found.', 404);
        }

        if (! URL::hasValidSignature($request)) {
            return response('This payment link has expired.', 410);
        }

        $data = $this->links->parse($payload);

        if ($data === null) {
            return response('This payment link is invalid.', 410);
        }

        return view('bkash::pay', [
            'amount' => $data['amount'],
            'invoice' => $data['invoice'],
            'name' => $data['name'] ?? '',
            'action' => $request->fullUrl(),
        ]);
    }

    public function pay(Request $request, string $payload)
    {
        if (! config('bkash.payment_links.enabled', false)) {
            return response('Not found.', 404);
        }

        if (! URL::hasValidSignature($request)) {
            return response('This payment link has expired.', 410);
        }

        $data = $this->links->parse($payload);

        if ($data === null) {
            return response('This payment link is invalid.', 410);
        }

        $payment = Bkash::payment()->create([
            'amount' => $data['amount'],
            'invoice' => $data['invoice'],
            'payer_reference' => $data['invoice'],
        ]);

        return redirect()->away($payment->bkashUrl() ?? '/');
    }
}
