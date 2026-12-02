<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Routing\Controller;
use Nafiur\Bkash\Models\BkashPayment;

/**
 * Minimal, publishable admin panel: a dashboard with counts and a
 * payments table. Access is fully controlled by your own middleware
 * (config `bkash.admin.middleware`, default ['web', 'auth']) so RBAC
 * stays in your application's hands.
 */
class BkashAdminController extends Controller
{
    public function index()
    {
        $this->ensureEnabled();

        $payments = $this->hasPersistence()
            ? BkashPayment::query()
            : null;

        return view('bkash::admin-dashboard', [
            'enabled' => true,
            'persistence' => $this->hasPersistence(),
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'total' => $payments?->count() ?? 0,
            'completed' => $payments?->where('transaction_status', 'Completed')->count() ?? 0,
            'unresolved' => $payments?->whereIn('transaction_status', ['Initiated', 'Authorized'])->count() ?? 0,
            'volume' => $payments?->where('transaction_status', 'Completed')->sum('amount') ?? 0,
            'latest' => $this->hasPersistence()
                ? BkashPayment::latest()->limit(8)->get()
                : collect(),
        ]);
    }

    public function payments()
    {
        $this->ensureEnabled();

        return view('bkash::admin-payments', [
            'payments' => $this->hasPersistence()
                ? BkashPayment::latest()->paginate(25)
                : collect(),
        ]);
    }

    protected function ensureEnabled(): void
    {
        abort_unless(config('bkash.admin.enabled', false), 404);
    }

    protected function hasPersistence(): bool
    {
        return (bool) config('bkash.features.persist_payments', false);
    }
}
