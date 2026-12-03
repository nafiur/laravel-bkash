@extends('bkash::layouts.admin')

@section('title', 'Webhooks')

@section('content')
    <div class="page-head">
        <div>
            <h1>Webhooks</h1>
            <p class="sub">Verified bKash IPN notifications (signature-checked only)</p>
        </div>
    </div>

    @if (! $persistence)
        <p class="warn">No webhooks recorded. Enable <code>BKASH_WEBHOOKS_ENABLED</code> + <code>BKASH_PERSIST_PAYMENTS=true</code>. Rejected notifications are never stored.</p>
    @else
        <div class="card">
            <form method="GET" class="filters">
                <input class="input" type="search" name="q" placeholder="Search payment / trx…" value="{{ $search }}">
                <button type="submit" class="btn-ghost">Filter</button>
            </form>
            <table>
                <thead><tr><th>Message</th><th>Type</th><th>Payment</th><th>TrxID</th><th>Status</th><th>Received</th></tr></thead>
                <tbody>
                @forelse ($webhooks as $w)
                    <tr>
                        <td class="mono">{{ $w->message_id }}</td>
                        <td>{{ $w->type }}</td>
                        <td class="mono">{{ $w->payment_id }}</td>
                        <td class="mono">{{ $w->trx_id }}</td>
                        <td><span class="badge {{ strtolower((string) $w->transaction_status) === 'completed' ? 'green' : '' }}">{{ $w->transaction_status }}</span></td>
                        <td>{{ $w->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No webhooks.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="pagination">@if (method_exists($webhooks, 'links')){{ $webhooks->links() }}@endif</div>
        </div>
    @endif
@endsection
