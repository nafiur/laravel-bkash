<?php

namespace Nafiur\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Nafiur\Bkash\Client\TokenManager;
use Nafiur\Bkash\DynamicCharging\FeeModel;
use Nafiur\Bkash\DynamicCharging\FeeRule;
use Nafiur\Bkash\Exceptions\BkashAuthException;
use Nafiur\Bkash\Exceptions\BkashException;
use Nafiur\Bkash\Facades\Bkash;
use Nafiur\Bkash\Models\BkashAgreement;
use Nafiur\Bkash\Models\BkashPayment;
use Nafiur\Bkash\Models\BkashRefund;
use Nafiur\Bkash\Models\BkashRequestLog;
use Nafiur\Bkash\Models\BkashWebhook;

/**
 * Publishable admin panel: dashboard with KPI cards, transaction history chart,
 * cash flow summary, and searchable payments table. Access is controlled by
 * config `bkash.admin.middleware` (default ['web', 'auth']).
 */
class BkashAdminController extends Controller
{
    public function index()
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence();
        $hasPaymentsTable = $persistence && Schema::hasTable('bkash_payments');
        $hasRefundsTable = $persistence && Schema::hasTable('bkash_refunds');

        $total = $hasPaymentsTable ? BkashPayment::query()->count() : 0;
        $completed = $hasPaymentsTable ? BkashPayment::query()->where('transaction_status', 'Completed')->count() : 0;
        $unresolved = $hasPaymentsTable ? BkashPayment::query()->whereIn('transaction_status', ['Initiated', 'Authorized'])->count() : 0;
        $volume = $hasPaymentsTable ? (float) BkashPayment::query()->where('transaction_status', 'Completed')->sum('amount') : 0.0;
        $refundedVolume = $hasRefundsTable ? (float) BkashRefund::query()->where('transaction_status', 'Completed')->sum('amount') : 0.0;

        $latest = $hasPaymentsTable
            ? BkashPayment::latest()->limit(8)->get()
            : collect();

        [$chartLabels, $chartInflow, $chartOutflow] = $this->buildMonthlySeries(
            $hasPaymentsTable,
            $hasRefundsTable
        );

        return view('bkash::admin-dashboard', [
            'enabled' => true,
            'persistence' => $persistence,
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'total' => $total,
            'completed' => $completed,
            'unresolved' => $unresolved,
            'volume' => $volume,
            'refundedVolume' => $refundedVolume,
            'netVolume' => max(0.0, $volume - $refundedVolume),
            'latest' => $latest,
            'chartLabels' => $chartLabels,
            'chartInflow' => $chartInflow,
            'chartOutflow' => $chartOutflow,
        ]);
    }

    public function payments(Request $request)
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence() && Schema::hasTable('bkash_payments');
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $payments = $persistence
            ? BkashPayment::query()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('payment_id', 'like', "%{$search}%")
                            ->orWhere('trx_id', 'like', "%{$search}%")
                            ->orWhere('merchant_invoice_number', 'like', "%{$search}%");
                    });
                })
                ->when($status !== '', fn ($query) => $query->where('transaction_status', $status))
                ->latest()
                ->paginate(25)
                ->withQueryString()
            : collect();

        return view('bkash::admin-payments', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'persistence' => $persistence,
            'payments' => $payments,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function refunds(Request $request)
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence() && Schema::hasTable('bkash_refunds');
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $refunds = $persistence
            ? BkashRefund::query()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('payment_id', 'like', "%{$search}%")
                            ->orWhere('trx_id', 'like', "%{$search}%")
                            ->orWhere('refund_trx_id', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
                })
                ->when($status !== '', fn ($query) => $query->where('transaction_status', $status))
                ->latest()
                ->paginate(25)
                ->withQueryString()
            : collect();

        return view('bkash::admin-refunds', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'persistence' => $persistence,
            'refunds' => $refunds,
            'search' => $search,
            'status' => $status,
            'prefill' => [
                'payment_id' => (string) $request->query('payment_id', ''),
                'trx_id' => (string) $request->query('trx_id', ''),
                'refund_amount' => (string) $request->query('amount', ''),
            ],
        ]);
    }

    public function storeRefund(Request $request)
    {
        $this->ensureEnabled();

        $validated = $request->validate([
            'payment_id' => ['required', 'string'],
            'trx_id' => ['required', 'string'],
            'refund_amount' => ['required', 'numeric', 'min:0.01'],
            'sku' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            // Approval gate: re-checks live payment + refund history
            // against bKash's rules before anything reaches bKash.
            [$refund] = Bkash::refund()->refundIfEligible($validated);
        } catch (BkashException $e) {
            return back()
                ->withInput()
                ->with('bkash_error', $e->getMessage());
        }

        return redirect()
            ->route('bkash.admin.refunds')
            ->with('bkash_success', 'Refund processed'.($refund->refundTrxId() ? " ({$refund->refundTrxId()})" : '').'.');
    }

    public function health(Request $request)
    {
        $this->ensureEnabled();

        $accounts = array_keys((array) config('bkash.accounts', ['default' => []]));
        $account = (string) ($request->query('account') ?: config('bkash.default', 'default'));
        $credentials = (array) config("bkash.accounts.{$account}", []);

        $checks = [];
        $allSet = ! empty($credentials);
        foreach (['app_key', 'app_secret', 'username', 'password', 'callback_url'] as $key) {
            $isSet = ! empty($credentials[$key]);
            if ($key !== 'callback_url') {
                $allSet = $allSet && $isSet;
            }
            $checks[] = [
                'label' => ucwords(str_replace('_', ' ', $key)),
                'key' => $key,
                'set' => $isSet,
                'required' => $key !== 'callback_url',
            ];
        }

        $sandbox = (bool) config('bkash.sandbox', true);

        return view('bkash::admin-health', [
            'accounts' => $accounts,
            'account' => $account,
            'checks' => $checks,
            'healthy' => $allSet,
            'sandbox' => $sandbox,
            'apiVersion' => (string) ($credentials['api_version'] ?? config('bkash.api_version', 'v2')),
            'baseUrl' => (string) ($sandbox ? config('bkash.urls.sandbox') : config('bkash.urls.production')),
            'persistence' => $this->hasPersistence(),
            'webhooksEnabled' => (bool) config('bkash.webhooks.enabled', false),
            'loggingEnabled' => (bool) config('bkash.logging.enabled', false),
        ]);
    }

    public function testToken(Request $request)
    {
        $this->ensureEnabled();

        $account = (string) ($request->input('account') ?: config('bkash.default', 'default'));

        try {
            (new TokenManager((array) config('bkash'), $account))->getToken();
        } catch (BkashAuthException $e) {
            return redirect()
                ->route('bkash.admin.health', ['account' => $account])
                ->with('bkash_error', 'Live token check failed: '.$e->getMessage());
        }

        return redirect()
            ->route('bkash.admin.health', ['account' => $account])
            ->with('bkash_success', "Live token check succeeded for account [{$account}].");
    }

    public function agreements(Request $request)
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence() && Schema::hasTable('bkash_agreements');
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $agreements = $persistence
            ? BkashAgreement::query()
                ->when($search !== '', fn ($q) => $q->where(function ($x) use ($search) {
                    $x->where('agreement_id', 'like', "%{$search}%")->orWhere('payer_account', 'like', "%{$search}%");
                }))
                ->when($status !== '', fn ($q) => $q->where('agreement_status', $status))
                ->latest()->paginate(25)->withQueryString()
            : collect();

        return view('bkash::admin-agreements', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'persistence' => $persistence,
            'agreements' => $agreements,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function cancelAgreement(Request $request)
    {
        $this->ensureEnabled();

        $validated = $request->validate(['agreement_id' => ['required', 'string']]);

        try {
            Bkash::agreement()->cancel($validated['agreement_id']);
        } catch (BkashException $e) {
            return back()->with('bkash_error', $e->getMessage());
        }

        return back()->with('bkash_success', 'Agreement cancelled.');
    }

    public function recurring(Request $request)
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence() && Schema::hasTable('bkash_agreements');
        $search = trim((string) $request->query('q', ''));

        // Recurring charges run against saved (Completed) agreements.
        $agreements = $persistence
            ? BkashAgreement::query()
                ->where('agreement_status', 'Completed')
                ->when($search !== '', fn ($q) => $q->where('agreement_id', 'like', "%{$search}%"))
                ->latest()->paginate(25)->withQueryString()
            : collect();

        return view('bkash::admin-recurring', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'persistence' => $persistence,
            'agreements' => $agreements,
            'search' => $search,
            'recurringEnabled' => (bool) config('bkash.features.recurring', true) && (bool) config('bkash.features.agreements', true),
        ]);
    }

    public function chargeRecurring(Request $request)
    {
        $this->ensureEnabled();

        $validated = $request->validate([
            'agreement_id' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'invoice' => ['required', 'string', 'max:255'],
        ]);

        try {
            // creates a payment-with-agreement; execution safe with query fallback
            $payment = Bkash::recurring()->chargeScheduled($validated);
        } catch (BkashException $e) {
            return back()->withInput()->with('bkash_error', $e->getMessage());
        }

        return back()->with('bkash_success', 'Recurring charge created'.($payment->trxId() ? " ({$payment->trxId()})" : '.'));
    }

    public function dynamicCharging(Request $request)
    {
        $this->ensureEnabled();

        return view('bkash::admin-dynamic-charging', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'enabled' => (bool) config('bkash.features.dynamic_charging', true) && (bool) config('bkash.features.payments', true),
        ]);
    }

    public function storeDynamicCharging(Request $request)
    {
        $this->ensureEnabled();

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'invoice' => ['required', 'string', 'max:255'],
            'payer_reference' => ['nullable', 'string', 'max:32'],
            'fee_model' => ['required', 'in:fixed,percentage,slab'],
            'fee' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0'],
            'customer_share' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'sub_merchant_name' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $rule = new FeeRule(
                model: FeeModel::from($validated['fee_model']),
                fee: (float) ($validated['fee'] ?? 0),
                percentage: (float) ($validated['percentage'] ?? 0),
                customerShare: (float) ($validated['customer_share'] ?? 1),
            );

            [$payment, $breakdown] = Bkash::dynamicCharging()->create([
                'amount' => $validated['amount'],
                'invoice' => $validated['invoice'],
                'payer_reference' => $validated['payer_reference'] ?: '01929918378',
                'sub_merchant_name' => $validated['sub_merchant_name'] ?? null,
            ], $rule);
        } catch (BkashException $e) {
            return back()->withInput()->with('bkash_error', $e->getMessage());
        }

        // Real payment: send customer to bKash to pay. Fake/no URL: show breakdown.
        if ($payment->bkashUrl()) {
            return redirect()->away($payment->bkashUrl());
        }

        return back()->with('bkash_success', 'Dynamic Charging payment created. Total charged: '.number_format($breakdown->totalCharged, 2));
    }

    public function webhooks(Request $request)
    {
        $this->ensureEnabled();

        $persistence = $this->hasPersistence() && Schema::hasTable('bkash_webhooks');
        $search = trim((string) $request->query('q', ''));

        $webhooks = $persistence
            ? BkashWebhook::query()
                ->when($search !== '', fn ($q) => $q->where('payment_id', 'like', "%{$search}%")->orWhere('trx_id', 'like', "%{$search}%"))
                ->latest()->paginate(25)->withQueryString()
            : collect();

        return view('bkash::admin-webhooks', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'persistence' => $persistence,
            'webhooks' => $webhooks,
            'search' => $search,
        ]);
    }

    public function logs(Request $request)
    {
        $this->ensureEnabled();

        $hasTable = Schema::hasTable('bkash_logs');
        $failedOnly = $request->boolean('failed');
        $search = trim((string) $request->query('q', ''));

        $logs = $hasTable
            ? BkashRequestLog::query()
                ->when($failedOnly, fn ($q) => $q->where('failed', true))
                ->when($search !== '', fn ($q) => $q->where('endpoint', 'like', "%{$search}%"))
                ->latest()->paginate(25)->withQueryString()
            : collect();

        return view('bkash::admin-logs', [
            'sandbox' => (bool) config('bkash.sandbox', true),
            'apiVersion' => (string) config('bkash.api_version', 'v2'),
            'hasTable' => $hasTable,
            'loggingEnabled' => (bool) config('bkash.logging.database', false),
            'logs' => $logs,
            'failedOnly' => $failedOnly,
            'search' => $search,
        ]);
    }

    /**
     * Build a 6-month series in PHP so aggregation works identically on SQLite, MySQL, and PostgreSQL.
     *
     * @return array{0: array<int, string>, 1: array<int, float>, 2: array<int, float>}
     */
    protected function buildMonthlySeries(bool $hasPaymentsTable, bool $hasRefundsTable): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[$date->format('Y-m')] = [
                'label' => $date->format('M'),
                'inflow' => 0.0,
                'outflow' => 0.0,
            ];
        }

        $since = now()->subMonths(5)->startOfMonth();

        if ($hasPaymentsTable) {
            $rows = BkashPayment::query()
                ->where('transaction_status', 'Completed')
                ->where('created_at', '>=', $since)
                ->get(['amount', 'created_at']);

            foreach ($rows as $row) {
                $key = $row->created_at?->format('Y-m');
                if ($key !== null && isset($months[$key])) {
                    $months[$key]['inflow'] += (float) $row->amount;
                }
            }
        }

        if ($hasRefundsTable) {
            $refunds = BkashRefund::query()
                ->where('transaction_status', 'Completed')
                ->where('created_at', '>=', $since)
                ->get(['amount', 'created_at']);

            foreach ($refunds as $row) {
                $key = $row->created_at?->format('Y-m');
                if ($key !== null && isset($months[$key])) {
                    $months[$key]['outflow'] += (float) $row->amount;
                }
            }
        }

        return [
            array_values(array_map(fn ($m) => $m['label'], $months)),
            array_values(array_map(fn ($m) => round($m['inflow'], 2), $months)),
            array_values(array_map(fn ($m) => round($m['outflow'], 2), $months)),
        ];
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
