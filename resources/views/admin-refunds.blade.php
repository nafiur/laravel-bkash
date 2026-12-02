@extends('bkash::layouts.admin')

@section('title', 'bKash Refunds')
@section('topbar-title', 'Refunds')

@section('topbar-actions')
    <a href="{{ route('bkash.admin.payments') }}" class="btn-ghost">View Payments</a>
@endsection

@push('styles')
<style>
    .form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .field label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
    .field .input { width: 100%; }
    .hint { font-size: 12px; color: var(--muted); }
    @media (max-width: 900px) { .form-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Refunds</h1>
            <p class="sub">Issue full or partial refunds and track refund history.</p>
        </div>
        <a href="{{ route('bkash.admin.payments') }}" class="btn-primary">← View Payments</a>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px;">Issue Refund</h2>
        <form method="POST" action="{{ route('bkash.admin.refunds.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="payment_id">Payment ID</label>
                    <input id="payment_id" type="text" name="payment_id" class="input" required value="{{ old('payment_id', $prefill['payment_id'] ?? '') }}" placeholder="TR0011...">
                </div>
                <div class="field">
                    <label for="trx_id">Original TrxID</label>
                    <input id="trx_id" type="text" name="trx_id" class="input" required value="{{ old('trx_id', $prefill['trx_id'] ?? '') }}" placeholder="8N7A6B...">
                </div>
                <div class="field">
                    <label for="refund_amount">Refund Amount (BDT)</label>
                    <input id="refund_amount" type="number" step="0.01" min="0.01" name="refund_amount" class="input" required value="{{ old('refund_amount', $prefill['refund_amount'] ?? '') }}" placeholder="100.00">
                </div>
                <div class="field">
                    <label for="sku">SKU</label>
                    <input id="sku" type="text" name="sku" class="input" required value="{{ old('sku') }}" placeholder="SKU-123">
                </div>
                <div class="field" style="grid-column: span 2;">
                    <label for="reason">Reason</label>
                    <input id="reason" type="text" name="reason" class="input" required value="{{ old('reason') }}" placeholder="Customer requested refund">
                </div>
            </div>
            <div style="margin-top:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <span class="hint">bKash rules: up to 10 partial refunds within 60 days; 10-minute duplicate guard applies.</span>
                <button type="submit" class="btn-primary">Submit Refund</button>
            </div>
        </form>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('bkash.admin.refunds') }}" class="filters">
            <input type="text" name="q" value="{{ $search ?? '' }}" class="input" style="min-width:260px;" placeholder="Search Refund TrxID, Payment ID, or SKU...">
            <select name="status" class="select">
                <option value="">All Statuses</option>
                @foreach (['Completed', 'Pending', 'Failed'] as $opt)
                    <option value="{{ $opt }}" @selected(($status ?? '') === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                <tr>
                    <th>Refund TrxID</th>
                    <th>Payment ID</th>
                    <th>Original TrxID</th>
                    <th>SKU</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th style="text-align:right;">Amount</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($refunds as $refund)
                    @php
                        $st = strtolower((string) $refund->transaction_status);
                        $badgeClass = $st === 'completed' ? 'green' : ($st === 'failed' ? 'red' : 'amber');
                    @endphp
                    <tr>
                        <td class="mono">{{ $refund->refund_trx_id ?: '—' }}</td>
                        <td class="mono">{{ $refund->payment_id }}</td>
                        <td class="mono">{{ $refund->trx_id }}</td>
                        <td>{{ $refund->sku ?: '—' }}</td>
                        <td>{{ $refund->reason ?: '—' }}</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $refund->transaction_status }}</span></td>
                        <td style="color:var(--muted);">{{ $refund->updated_at?->diffForHumans() }}</td>
                        <td class="tabular" style="text-align:right; font-weight:600;">৳{{ number_format((float) $refund->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center; color:var(--muted); padding:28px;">No refunds recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">@if (method_exists($refunds, 'links')){{ $refunds->links() }}@endif</div>
    </div>
@endsection
