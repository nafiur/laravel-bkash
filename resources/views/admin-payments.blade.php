@extends('bkash::layouts.admin')

@section('title', 'bKash Payments')
@section('topbar-title', 'Transactions')

@section('topbar-actions')
    <a href="{{ route('bkash.admin.refunds') }}" class="btn-ghost">Refunds</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h1>Payments</h1>
            <p class="sub">Search, filter, and inspect recorded bKash checkout transactions.</p>
        </div>
        <a href="{{ route('bkash.admin.dashboard') }}" class="btn-primary">← Back to Overview</a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('bkash.admin.payments') }}" class="filters">
            <input type="text" name="q" value="{{ $search ?? '' }}" class="input" style="min-width:260px;" placeholder="Search Payment ID, TrxID, or Invoice...">
            <select name="status" class="select">
                <option value="">All Statuses</option>
                @foreach (['Completed', 'Initiated', 'Authorized', 'Failed', 'Cancelled'] as $opt)
                    <option value="{{ $opt }}" @selected(($status ?? '') === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>TrxID</th>
                    <th>Invoice</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th style="text-align:right;">Amount</th>
                    <th style="text-align:right;">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($payments as $payment)
                    @php
                        $st = strtolower((string) $payment->transaction_status);
                        $badgeClass = $st === 'completed' ? 'green' : (in_array($st, ['failed', 'cancelled'], true) ? 'red' : 'amber');
                    @endphp
                    <tr>
                        <td class="mono">{{ $payment->payment_id }}</td>
                        <td class="mono">{{ $payment->trx_id ?: '—' }}</td>
                        <td>{{ $payment->merchant_invoice_number ?: '—' }}</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $payment->transaction_status }}</span></td>
                        <td style="color:var(--muted);">{{ $payment->updated_at?->diffForHumans() }}</td>
                        <td class="tabular" style="text-align:right; font-weight:600;">৳{{ number_format((float) $payment->amount, 2) }}</td>
                        <td style="text-align:right;">
                            @if ($st === 'completed' && $payment->trx_id)
                                <a href="{{ route('bkash.admin.refunds', ['payment_id' => $payment->payment_id, 'trx_id' => $payment->trx_id, 'amount' => $payment->amount]) }}" style="color:var(--brand); font-weight:600; text-decoration:none; font-size:12px;">Refund</a>
                            @else
                                <span style="color:var(--muted);">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center; color:var(--muted); padding:28px;">No payments recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">@if (method_exists($payments, 'links')){{ $payments->links() }}@endif</div>
    </div>
@endsection
