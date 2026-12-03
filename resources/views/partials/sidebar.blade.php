@php
    $sidebarSandbox = $sandbox ?? (bool) config('bkash.sandbox', true);
    $sidebarVersion = $apiVersion ?? (string) config('bkash.api_version', 'v2');
    $sidebarAccount = $account ?? (string) config('bkash.default', 'default');
@endphp

<aside class="sidebar" id="bkashSidebar">
    <div>
        <a href="{{ route('bkash.admin.dashboard') }}" class="brand">
            <span class="brand-icon">bK</span>
            <span class="hide-collapsed">bKash Pay</span>
        </a>

        <div class="nav-label hide-collapsed">General</div>
        <a href="{{ route('bkash.admin.dashboard') }}" class="nav-link {{ request()->routeIs('bkash.admin.dashboard') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <span class="hide-collapsed">Overview</span>
        </a>
        <a href="{{ route('bkash.admin.payments') }}" class="nav-link {{ request()->routeIs('bkash.admin.payments') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span class="hide-collapsed">Transactions</span>
        </a>
        <a href="{{ route('bkash.admin.refunds') }}" class="nav-link {{ request()->routeIs('bkash.admin.refunds*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
            <span class="hide-collapsed">Refunds</span>
        </a>

        <div class="nav-label hide-collapsed">Recurring & Charging</div>
        <a href="{{ route('bkash.admin.agreements') }}" class="nav-link {{ request()->routeIs('bkash.admin.agreements*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span class="hide-collapsed">Agreements</span>
        </a>
        <a href="{{ route('bkash.admin.recurring') }}" class="nav-link {{ request()->routeIs('bkash.admin.recurring*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            <span class="hide-collapsed">Recurring</span>
        </a>
        <a href="{{ route('bkash.admin.dynamic-charging') }}" class="nav-link {{ request()->routeIs('bkash.admin.dynamic-charging*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            <span class="hide-collapsed">Dynamic Charging</span>
        </a>

        <div class="nav-label hide-collapsed">System</div>
        <a href="{{ route('bkash.admin.webhooks') }}" class="nav-link {{ request()->routeIs('bkash.admin.webhooks*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            <span class="hide-collapsed">Webhooks</span>
        </a>
        <a href="{{ route('bkash.admin.logs') }}" class="nav-link {{ request()->routeIs('bkash.admin.logs*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span class="hide-collapsed">Request Logs</span>
        </a>
        <a href="{{ route('bkash.admin.health') }}" class="nav-link {{ request()->routeIs('bkash.admin.health*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            <span class="hide-collapsed">Health</span>
        </a>
    </div>

    <div class="sidebar-footer">
        <div class="merchant-card">
            <span class="avatar">bK</span>
            <div class="merchant-meta hide-collapsed">
                <strong>{{ $sidebarAccount }}</strong>
                <small>{{ $sidebarSandbox ? 'Sandbox Mode' : 'Production Mode' }} · {{ $sidebarVersion }}</small>
            </div>
        </div>
    </div>
</aside>
