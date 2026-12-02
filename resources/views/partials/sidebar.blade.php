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

        <div class="nav-label hide-collapsed">System</div>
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
