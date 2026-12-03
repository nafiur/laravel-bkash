@extends('bkash::layouts.admin')

@section('title', 'Agreements')

@section('content')
    <div class="page-head">
        <div>
            <h1>Agreements</h1>
            <p class="sub">Saved bKash accounts (recurring payment mandates)</p>
        </div>
    </div>

    @if (! $persistence)
        <p class="warn">No agreements recorded. Enable <code>BKASH_PERSIST_PAYMENTS=true</code> + migrations; executed agreements appear here.</p>
    @else
        <div class="card">
            <form method="GET" class="filters">
                <input class="input" type="search" name="q" placeholder="Search agreement / payer…" value="{{ $search }}">
                <select class="select" name="status">
                    <option value="">All statuses</option>
                    @foreach (['Completed', 'Initiated', 'Cancelled'] as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-ghost">Filter</button>
            </form>

            <table>
                <thead><tr><th>Agreement</th><th>Payment</th><th>Payer</th><th>Reference</th><th>Status</th><th>Executed</th><th></th></tr></thead>
                <tbody>
                @forelse ($agreements as $a)
                    <tr>
                        <td class="mono">{{ $a->agreement_id }}</td>
                        <td class="mono">{{ $a->payment_id }}</td>
                        <td>{{ $a->payer_account }}</td>
                        <td>{{ $a->payer_reference }}</td>
                        <td><span class="badge {{ $a->isCompleted() ? 'green' : ($a->agreement_status === 'Cancelled' ? 'red' : '') }}">{{ $a->agreement_status }}</span></td>
                        <td>{{ $a->executed_at?->format('Y-m-d') }}</td>
                        <td>
                            @if ($a->isCompleted())
                                <form method="POST" action="{{ route('bkash.admin.agreements.cancel') }}" onsubmit="return confirm('Cancel this agreement?');">
                                    @csrf
                                    <input type="hidden" name="agreement_id" value="{{ $a->agreement_id }}">
                                    <button type="submit" class="btn-ghost">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No agreements.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="pagination">@if (method_exists($agreements, 'links')){{ $agreements->links() }}@endif</div>
        </div>
    @endif
@endsection
