@extends('bkash::layouts.admin')

@section('title', 'Recurring Payments')

@section('content')
    <div class="page-head">
        <div>
            <h1>Recurring Payment</h1>
            <p class="sub">Scheduled charges against saved agreements</p>
        </div>
    </div>

    @if (! $recurringEnabled)
        <p class="warn">Recurring is disabled (<code>BKASH_RECURRING_ENABLED</code> / <code>BKASH_AGREEMENTS_ENABLED</code>) or not available on your bKash merchant.</p>
    @endif

    <div class="card">
        <h2 class="card-title">Charge Now</h2>
        <p class="sub" style="margin:4px 0 14px;">
            Creates a payment-with-agreement + executes safely. Schedule recurring runs in your app
            (<code>Schedule::command(...)->monthly()</code>). Full no-approval recurring depends on your bKash Recurring Payment product.
        </p>
        <form method="POST" action="{{ route('bkash.admin.recurring.charge') }}" class="filters">
            @csrf
            <input class="input" name="agreement_id" placeholder="agreementID" required value="{{ old('agreement_id') }}" style="min-width:200px;">
            <input class="input" name="amount" type="number" step="0.01" min="0.01" placeholder="Amount" required style="max-width:120px;">
            <input class="input" name="invoice" placeholder="Invoice (unique)" required style="min-width:150px;">
            <button type="submit" class="btn-primary">Charge</button>
        </form>
    </div>

    @if (! $persistence)
        <p class="warn">No saved agreements listed. Enable <code>BKASH_PERSIST_PAYMENTS=true</code>.</p>
    @else
        <div class="card">
            <form method="GET" class="filters">
                <input class="input" type="search" name="q" placeholder="Search agreement…" value="{{ $search }}">
                <button type="submit" class="btn-ghost">Filter</button>
            </form>
            <table>
                <thead><tr><th>Agreement</th><th>Payer</th><th>Since</th></tr></thead>
                <tbody>
                @forelse ($agreements as $a)
                    <tr><td class="mono">{{ $a->agreement_id }}</td><td>{{ $a->payer_account }}</td><td>{{ $a->executed_at?->format('Y-m-d') }}</td></tr>
                @empty
                    <tr><td colspan="3">No completed agreements.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="pagination">@if (method_exists($agreements, 'links')){{ $agreements->links() }}@endif</div>
        </div>
    @endif
@endsection
