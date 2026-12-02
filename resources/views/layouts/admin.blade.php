<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'bKash Admin')</title>
    <style>
        :root {
            --sidebar-bg: #16133a;
            --sidebar-bg-2: #1e194d;
            --sidebar-hover: rgba(255, 255, 255, 0.07);
            --sidebar-active: linear-gradient(90deg, rgba(226, 19, 110, 0.24), rgba(99, 102, 241, 0.22));
            --sidebar-text: #c2c0df;
            --bg: #f6f8fc;
            --card: #ffffff;
            --border: #e6eaf2;
            --text: #0f172a;
            --muted: #64748b;
            --green: #16a34a;
            --green-soft: #dcfce7;
            --red: #dc2626;
            --red-soft: #fee2e2;
            --amber: #f59e0b;
            --amber-soft: #fef3c7;
            --orange: #ea580c;
            --brand: #e2136e;
            --dark-btn: #0f172a;
            --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 14px rgba(15, 23, 42, 0.03);
            --shadow-md: 0 10px 30px rgba(15, 23, 42, 0.08);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            min-height: 100vh;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            -webkit-font-smoothing: antialiased;
        }
        .tabular { font-variant-numeric: tabular-nums; }

        /* Sidebar */
        .sidebar {
            width: 256px;
            background: linear-gradient(180deg, var(--sidebar-bg) 0%, var(--sidebar-bg-2) 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            padding: 20px 14px;
            transition: width .2s ease, transform .2s ease;
            border-right: 1px solid rgba(255, 255, 255, 0.06);
        }
        .sidebar.collapsed { width: 76px; }
        .sidebar.collapsed .hide-collapsed { display: none; }
        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 4px 10px 22px;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: -0.02em;
            text-decoration: none;
            color: #fff;
        }
        .brand-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: linear-gradient(135deg, #e2136e, #ff4d8d);
            box-shadow: 0 6px 16px rgba(226, 19, 110, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
            flex-shrink: 0;
        }
        .nav-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #8480b3;
            padding: 12px 12px 6px;
            font-weight: 600;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border-radius: 10px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 3px;
            transition: background .15s, color .15s, transform .15s;
        }
        .nav-link:hover { background: var(--sidebar-hover); color: #fff; }
        .nav-link.active {
            background: var(--sidebar-active);
            color: #fff;
            box-shadow: inset 3px 0 0 #e2136e;
        }
        .nav-link svg { width: 17px; height: 17px; flex-shrink: 0; opacity: .9; }
        .sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 14px;
        }
        .merchant-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 10px 6px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.04);
        }
        .avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: linear-gradient(135deg, #e2136e, #6366f1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            flex-shrink: 0;
        }
        .merchant-meta { font-size: 13px; line-height: 1.3; overflow: hidden; }
        .merchant-meta strong { display: block; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; }
        .merchant-meta small { display: block; color: #9c98c7; font-size: 11px; }

        /* Main & Topbar */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            height: 62px;
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .topbar-title { font-size: 14px; font-weight: 600; color: var(--text); }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn {
            border: 1px solid var(--border);
            background: #fff;
            border-radius: 9px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--muted);
            transition: background .15s, color .15s;
        }
        .icon-btn:hover { background: #f8fafc; color: var(--text); }

        /* Pills, Buttons, Cards */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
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
            border-radius: 9px;
            padding: 9px 15px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: transform .12s, opacity .15s, box-shadow .15s;
        }
        .btn-primary:hover { opacity: .92; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14); }
        .btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-ghost:hover { background: #f8fafc; }

        .content { padding: 26px 28px 40px; max-width: 1440px; width: 100%; margin: 0 auto; }
        .page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }
        .page-head h1 { margin: 0; font-size: 23px; font-weight: 700; letter-spacing: -0.025em; }
        .page-head .sub { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 22px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
        }
        .card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .card-title { font-size: 15px; font-weight: 600; margin: 0; letter-spacing: -0.01em; }
        .link-muted { font-size: 13px; color: var(--muted); text-decoration: underline; }

        /* Alerts */
        .warn, .alert {
            padding: 12px 16px;
            border-radius: 11px;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; }
        .warn code { background: rgba(154, 52, 18, 0.08); padding: 2px 6px; border-radius: 4px; }
        .alert.success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

        /* Forms & Tables */
        .filters { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
        .input, .select {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 9px 12px;
            font-size: 13px;
            background: #fff;
            color: var(--text);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .input:focus, .select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px 14px; font-size: 13px; border-bottom: 1px solid var(--border); }
        th { background: #f8fafc; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; font-weight: 600; color: var(--muted); }
        tbody tr { transition: background .12s; }
        tbody tr:hover { background: #f9fbff; }
        tbody tr:last-child td { border-bottom: none; }
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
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
