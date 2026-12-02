@php
    $topSandbox = $sandbox ?? (bool) config('bkash.sandbox', true);
    $topVersion = $apiVersion ?? (string) config('bkash.api_version', 'v2');
@endphp

<header class="topbar">
    <div class="topbar-left">
        <button class="icon-btn" type="button" onclick="toggleBkashSidebar()" title="Toggle sidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
        </button>
        <span class="topbar-title">@yield('topbar-title', 'bKash Admin')</span>
    </div>
    <div class="topbar-right">
        <span class="pill {{ $topSandbox ? 'sandbox' : 'live' }}">{{ $topSandbox ? 'Sandbox' : 'Production' }}</span>
        <span class="pill">API {{ $topVersion }}</span>
        @yield('topbar-actions')
    </div>
</header>
