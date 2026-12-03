@extends('bkash::layouts.admin')

@section('title', 'Request Logs')

@section('content')
    <div class="page-head">
        <div>
            <h1>Request Logs</h1>
            <p class="sub">Redacted audit of every bKash API call (<code>bkash_logs</code>)</p>
        </div>
    </div>

    @if (! $hasTable)
        <p class="warn">No <code>bkash_logs</code> table. Publish + migrate; set <code>BKASH_LOG_DATABASE=true</code>.</p>
    @else
        @if (! $loggingEnabled)
            <p class="warn">Table logging is off. Set <code>BKASH_LOG_DATABASE=true</code> to record new calls.</p>
        @endif
        <div class="card">
            <form method="GET" class="filters">
                <input class="input" type="search" name="q" placeholder="Filter endpoint…" value="{{ $search }}">
                <label class="pill"><input type="checkbox" name="failed" value="1" @checked($failedOnly)> failed only</label>
                <button type="submit" class="btn-ghost">Filter</button>
            </form>
            <table>
                <thead><tr><th>Endpoint</th><th>Status</th><th>ms</th><th>Account</th><th>Correlation</th><th>Error</th><th>When</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="mono">{{ $log->endpoint }}</td>
                        <td>{{ $log->http_status }}</td>
                        <td>{{ $log->duration_ms }}</td>
                        <td>{{ $log->account }}</td>
                        <td class="mono">{{ \Illuminate\Support\Str::limit($log->correlation_id, 12) }}</td>
                        <td>{{ \Illuminate\Support\Str::limit((string) $log->error, 60) }}</td>
                        <td>{{ $log->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No logs.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="pagination">@if (method_exists($logs, 'links')){{ $logs->links() }}@endif</div>
        </div>
    @endif
@endsection
