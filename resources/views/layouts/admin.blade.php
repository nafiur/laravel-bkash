<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'bKash Admin')</title>
    <style>
        :root {
            --sidebar-bg: #1c1847;
            --sidebar-hover: #26215c;
            --sidebar-active: #312b70;
            --sidebar-text: #c2c0df;
            --bg: #f8f9fc;
            --card: #ffffff;
            --border: #e5e7eb;
            --text: #111827;
            --muted: #6b7280;
            --green: #16a34a;
            --green-soft: #dcfce7;
            --red: #dc2626;
            --red-soft: #fee2e2;
            --amber: #f59e0b;
            --amber-soft: #fef3c7;
            --orange: #ea580c;
            --brand: #e2136e;
            --dark-btn: #111827;
            --shadow-sm: 0 1px 2px rgba(16, 24, 40, 0.04);
            --shadow-md: 0 4px 12px rgba(16, 24, 40, 0.08);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        .tabular { font-variant-numeric: tabular-nums; }

        /* Sidebar */
        .sidebar {
            width: 244px;
            background: var(--sidebar-bg);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            padding: 18px 12px;
            transition: width .15s ease, transform .15s ease;
        }
        .sidebar.collapsed { width: 70px; }
        .sidebar.collapsed .hide-collapsed { display: none; }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 20px;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.01em;
            text-decoration: none;
            color: #fff;
        }
        .brand-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--brand);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            flex-shrink: 0;
        }
        .nav-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #8b87b8;
            padding: 12px 10px 6px;
            font-weight: 600;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 7px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 2px;
        }
        .nav-link:hover { background: var(--sidebar-hover); color: #fff; }
        .nav-link.active { background: var(--sidebar-active); color: #fff; }
        .nav-link svg { width: 16px; height: 16px; flex-shrink: 0; opacity: .9; }
        .sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 12px;
        }
        .merchant-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 8px;
        }
        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            background: #312b70;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 12px;
            flex-shrink: 0;
        }
        .merchant-meta { font-size: 13px; line-height: 1.3; overflow: hidden; }
        .merchant-meta strong { display: block; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; }
        .merchant-meta small { display: block; color: #9c98c7; font-size: 11px; }

        /* Main & Topbar */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            height: 58px;
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .topbar-title { font-size: 14px; font-weight: 600; color: var(--text); }
        .topbar-right { display: flex; align-items: center; gap: 8px; }
        .icon-btn {
            border: 1px solid var(--border);
            background: #fff;
            border-radius: 7px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--muted);
        }
        .icon-btn:hover { background: #f9fafb; color: var(--text); }

        /* Pills, Buttons, Cards */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--text);
        }
        .pill.sandbox { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .pill.live { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: var(--dark-btn);
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary:hover { background: #1f2937; }
        .btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 7px;
            padding: 7px 13px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-ghost:hover { background: #f9fafb; }

        .content { padding: 24px 28px 36px; max-width: 1400px; width: 100%; margin: 0 auto; }
        .page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .page-head h1 { margin: 0; font-size: 21px; font-weight: 600; letter-spacing: -0.02em; }
        .page-head .sub { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 18px;
        }
        .card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .card-title { font-size: 14px; font-weight: 600; margin: 0; }
        .link-muted { font-size: 13px; color: var(--muted); text-decoration: underline; }

        /* Alerts */
        .warn, .alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; }
        .warn code { background: rgba(154, 52, 18, 0.08); padding: 2px 5px; border-radius: 4px; }
        .alert.success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

        /* Forms & Tables */
        .filters { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
        .input, .select {
            border: 1px solid var(--border);
            border-radius: 7px;
            padding: 8px 11px;
            font-size: 13px;
            background: #fff;
            color: var(--text);
            outline: none;
        }
        .input:focus, .select:focus { border-color: #6366f1; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 11px 12px; font-size: 13px; border-bottom: 1px solid var(--border); }
        th { background: #f9fafb; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; font-weight: 600; color: var(--muted); }
        tbody tr:hover { background: #f9fafb; }
        tbody tr:last-child td { border-bottom: none; }
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 500;
            background: #eef2ff;
            color: #3730a3;
        }
        .badge.green { background: var(--green-soft); color: #15803d; }
        .badge.amber { background: var(--amber-soft); color: #b45309; }
        .badge.red { background: var(--red-soft); color: #b91c1c; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
        .pagination { margin-top: 16px; font-size: 13px; }

        @media (max-width: 720px) {
            .sidebar {
                position: fixed;
                left: 0; top: 0; bottom: 0;
                z-index: 40;
                transform: translateX(-100%);
            }
            .sidebar.mobile-open { transform: translateX(0); }
            .content { padding: 16px; }
            .topbar { padding: 0 16px; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @include('bkash::partials.sidebar')

    <div class="main">
        @include('bkash::partials.topbar')

        <main class="content">
            @if (session('bkash_success'))
                <div class="alert success">{{ session('bkash_success') }}</div>
            @endif
            @if (session('bkash_error'))
                <div class="alert error">{{ session('bkash_error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert error">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleBkashSidebar() {
            const sb = document.getElementById('bkashSidebar');
            if (!sb) return;
            if (window.innerWidth <= 720) {
                sb.classList.toggle('mobile-open');
            } else {
                sb.classList.toggle('collapsed');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
