@extends('bkash::layouts.admin')

@section('title', 'bKash Health')
@section('topbar-title', 'System Health')

@push('styles')
<style>
    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
    .grid-2 .card { margin-bottom: 0; }
    .row-item {
        display: flex; align-items: center; justify-content: space-between;
        padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 13px;
    }
    .row-item:last-child { border-bottom: none; }
    @media (max-width: 900px) { .grid-2 { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Configuration &amp; Health</h1>
            <p class="sub">Verify credentials and feature flags without exposing secret values.</p>
        </div>

        @if (count($accounts) > 1)
            <form method="GET" action="{{ route('bkash.admin.health') }}">
                <select name="account" class="select" onchange="this.form.submit()">
                    @foreach ($accounts as $acc)
                        <option value="{{ $acc }}" @selected($acc === $account)>Account: {{ $acc }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="grid-2">
        <div class="card">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <h2 class="card-title" style="margin:0;">Credentials ({{ $account }})</h2>
                <span class="badge {{ $healthy ? 'green' : 'red' }}">{{ $healthy ? 'Healthy' : 'Incomplete' }}</span>
            </div>

            @foreach ($checks as $check)
                <div class="row-item">
                    <span>{{ $check['label'] }} @if (! $check['required'])<small style="color:var(--muted);">(optional)</small>@endif</span>
                    @if ($check['set'])
                        <span class="badge green">SET</span>
                    @else
                        <span class="badge {{ $check['required'] ? 'red' : 'amber' }}">MISSING</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="card">
            <h2 class="card-title" style="margin-bottom:10px;">Environment &amp; Features</h2>
            <div class="row-item">
                <span>Mode</span>
                <span class="badge {{ $sandbox ? 'amber' : 'green' }}">{{ $sandbox ? 'Sandbox' : 'Production' }}</span>
            </div>
            <div class="row-item">
                <span>API Version</span>
                <span class="mono">{{ $apiVersion }}</span>
            </div>
            <div class="row-item">
                <span>Base URL</span>
                <span class="mono">{{ $baseUrl }}</span>
            </div>
            <div class="row-item">
                <span>Payment Persistence</span>
                <span class="badge {{ $persistence ? 'green' : 'amber' }}">{{ $persistence ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <div class="row-item">
                <span>Webhooks</span>
                <span class="badge {{ $webhooksEnabled ? 'green' : 'amber' }}">{{ $webhooksEnabled ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <div class="row-item">
                <span>Request Logging</span>
                <span class="badge {{ $loggingEnabled ? 'green' : 'amber' }}">{{ $loggingEnabled ? 'Enabled' : 'Disabled' }}</span>
            </div>
        </div>
    </div>

    <div class="card" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 class="card-title" style="margin:0 0 4px;">Live Token Connectivity Test</h2>
            <p style="margin:0; font-size:13px; color:var(--muted);">Requests a token from bKash for account <strong>{{ $account }}</strong>. Note: bKash limits grant calls to 2/hour.</p>
        </div>
        <form method="POST" action="{{ route('bkash.admin.health.token') }}">
            @csrf
            <input type="hidden" name="account" value="{{ $account }}">
            <button type="submit" class="btn-primary">Test Live Token</button>
        </form>
    </div>
@endsection
