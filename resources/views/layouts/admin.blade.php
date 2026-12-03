<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'bKash Admin')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap">
    <style>
        /* =============================================================
           bKash Admin theme — premium light admin palette.
           Blade layout + partials; publishable via --tag=bkash-views.
           ============================================================= */
        :root {
            /* Palette */
            --background-primary-color: #f8fafb;
            --background-secondary-color: #fff;
            --text-primary-color: #44566c;
            --text-secondary-color: #8697a8;
            --primary-color: #0081ff;
            --blue-color-a15: rgba(0, 129, 255, .15);
            --blue-color-2: #0037fa;
            --secondary-color: #fdbf5e;
            --red-color: #fd594a;
            --green-color: #09b66d;
            --border-grey-color: #eaedf0;
            --grey-light-color-1: #f8fafb;
            --grey-light-color-2: #eef3f5;
            --grey-light-color-3: #eaedf0;
            --black-color: #15232e;
            --white-color: #fff;

            /* Layout */
            --card-border-radius: 10px;
            --radius-base: 5px;
            --card-shadow: 0px 2px 4px rgba(169, 194, 209, .05), 0px 12px 16px rgba(169, 194, 209, .1);
            --control-shadow: 0px 4px 4px rgba(169, 194, 209, .05), 0px 8px 16px rgba(169, 194, 209, .1);
            --font-family-default: "Roboto", sans-serif;
            --font-size-base: 15px;
            --header-height: 4.2667rem;
            --sidebar-width: 15rem;
            --sidebar-collapse-width: 64px;
            --container-width-xl: 1200px;
            --container-gutter: 1.6rem;
            --column-gutter: 10px;

            /* Compatibility aliases used by views */
            --sidebar-bg: var(--background-secondary-color);
            --sidebar-hover: var(--grey-light-color-1);
            --sidebar-active: var(--blue-color-a15);
            --sidebar-text: var(--text-primary-color);
            --bg: var(--background-primary-color);
            --card: var(--background-secondary-color);
            --border: var(--border-grey-color);
            --text: var(--text-primary-color);
            --muted: var(--text-secondary-color);
            --green: var(--green-color);
            --green-soft: rgba(9, 182, 109, .12);
            --red: var(--red-color);
            --red-soft: rgba(253, 89, 74, .12);
            --amber: var(--secondary-color);
            --amber-soft: rgba(253, 191, 94, .18);
            --orange: #ff8a48;
            --brand: var(--primary-color);
            --dark-btn: var(--primary-color);
            --shadow-sm: var(--card-shadow);
            --shadow-md: var(--control-shadow);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font-family-default);
            font-size: var(--font-size-base);
            background: var(--background-primary-color);
            color: var(--text-primary-color);
            display: flex;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        .tabular { font-variant-numeric: tabular-nums; }
        a { color: var(--primary-color); }

        /* Sidebar — light */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--background-secondary-color);
            color: var(--text-primary-color);
            border-right: 1px solid var(--border-grey-color);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            padding: 18px 12px;
            transition: width .15s ease, transform .15s ease;
        }
        .sidebar.collapsed { width: var(--sidebar-collapse-width); }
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
            color: var(--text-primary-color);
        }
        .brand-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--primary-color);
            color: #fff;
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
            color: var(--text-secondary-color);
            padding: 12px 10px 6px;
            font-weight: 600;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: var(--radius-base);
            color: var(--text-primary-color);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 2px;
        }
        .nav-link:hover { background: var(--grey-light-color-1); color: var(--text-primary-color); }
        .nav-link.active { background: var(--blue-color-a15); color: var(--primary-color); }
        .nav-link svg { width: 16px; height: 16px; flex-shrink: 0; opacity: .9; }
        .sidebar-footer {
            border-top: 1px solid var(--border-grey-color);
            padding-top: 12px;
        }
        .merchant-card { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 8px; }
        .avatar {
            width: 32px; height: 32px; border-radius: 999px;
            background: var(--blue-color-a15); color: var(--primary-color);
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 12px; flex-shrink: 0;
        }
        .merchant-meta { font-size: 13px; line-height: 1.3; overflow: hidden; }
        .merchant-meta strong { display: block; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; }
        .merchant-meta small { display: block; color: var(--text-secondary-color); font-size: 11px; }

        /* Main & Topbar */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: var(--background-secondary-color);
            border-bottom: 1px solid var(--border-grey-color);
            height: var(--header-height);
            padding: 0 28px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .topbar-title { font-size: 14px; font-weight: 600; color: var(--text-primary-color); }
        .topbar-right { display: flex; align-items: center; gap: 8px; }
        .icon-btn {
            border: 1px solid var(--border-grey-color); background: #fff; border-radius: var(--radius-base);
            width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; color: var(--text-secondary-color);
        }
        .icon-btn:hover { background: var(--grey-light-color-1); color: var(--text-primary-color); }

        /* Pills, Buttons, Cards */
        .pill {
            display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px;
            font-size: 12px; font-weight: 500; border: 1px solid var(--border-grey-color); background: #fff; color: var(--text-primary-color);
        }
        .pill.sandbox { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .pill.live { background: rgba(9, 182, 109, .1); border-color: rgba(9, 182, 109, .3); color: #065f46; }
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: var(--primary-color); color: #fff; border: none; border-radius: var(--radius-base);
            padding: 8px 14px; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer;
        }
        .btn-primary:hover { background: var(--blue-color-2); }
        .btn-ghost {
            display: inline-flex; align-items: center; gap: 6px; background: #fff; color: var(--text-primary-color);
            border: 1px solid var(--border-grey-color); border-radius: var(--radius-base); padding: 7px 13px;
            font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer;
        }
        .btn-ghost:hover { background: var(--grey-light-color-1); }

        .content { padding: 24px 28px 36px; max-width: var(--container-width-xl); width: 100%; margin: 0 auto; }
        .page-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; flex-wrap: wrap; }
        .page-head h1 { margin: 0; font-size: 21px; font-weight: 600; letter-spacing: -0.02em; }
        .page-head .sub { margin: 4px 0 0; font-size: 13px; color: var(--text-secondary-color); }
        .card {
            background: var(--background-secondary-color); border: none; border-radius: var(--card-border-radius);
            padding: 20px; box-shadow: var(--card-shadow); margin-bottom: 18px;
        }
        .card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .card-title { font-size: 14px; font-weight: 600; margin: 0; }
        .link-muted { font-size: 13px; color: var(--text-secondary-color); text-decoration: underline; }

        /* Alerts */
        .warn, .alert { padding: 11px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
        .warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; }
        .warn code { background: rgba(154, 52, 18, 0.08); padding: 2px 5px; border-radius: 4px; }
        .alert.success { background: rgba(9, 182, 109, .1); border: 1px solid rgba(9, 182, 109, .3); color: #065f46; }
        .alert.error { background: rgba(253, 89, 74, .08); border: 1px solid rgba(253, 89, 74, .3); color: #b91c1c; }

        /* Forms & Tables */
        .filters { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
        .input, .select {
            border: 1px solid var(--border-grey-color); border-radius: var(--radius-base); padding: 8px 11px;
            font-size: 13px; background: #fff; color: var(--text-primary-color); outline: none;
        }
        .input:focus, .select:focus { border-color: var(--primary-color); }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 11px 12px; font-size: 13px; border-bottom: 1px solid var(--border-grey-color); }
        th { background: var(--grey-light-color-1); font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; font-weight: 600; color: var(--text-secondary-color); }
        tbody tr:hover { background: var(--grey-light-color-1); }
        tbody tr:last-child td { border-bottom: none; }
        .badge { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 500; background: var(--blue-color-a15); color: var(--blue-color-2); }
        .badge.green { background: rgba(9, 182, 109, .12); color: #0f766e; }
        .badge.amber { background: rgba(253, 191, 94, .18); color: #b45309; }
        .badge.red { background: rgba(253, 89, 74, .12); color: #b91c1c; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
        .pagination { margin-top: 16px; font-size: 13px; }

        @media (max-width: 720px) {
            .sidebar { position: fixed; left: 0; top: 0; bottom: 0; z-index: 40; transform: translateX(-100%); }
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
