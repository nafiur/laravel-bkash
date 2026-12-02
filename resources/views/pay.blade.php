<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay {{ $invoice }} with bKash</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f5f7; margin: 0; display: flex; justify-content: center; align-items: center;
            min-height: 100vh; padding: 24px;
        }
        .card {
            background: #fff; border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,.08);
            padding: 40px 32px; max-width: 400px; width: 100%; text-align: center;
        }
        .brand { font-weight: 800; font-size: 22px; color: #e2136e; margin-bottom: 4px; }
        .muted { color: #6b7280; font-size: 14px; margin: 4px 0; }
        .amount { font-size: 40px; font-weight: 800; margin: 18px 0 4px; }
        .amount small { font-size: 16px; font-weight: 600; color: #6b7280; }
        button {
            margin-top: 28px; width: 100%; padding: 14px; border: none; border-radius: 12px;
            background: #e2136e; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer;
        }
        button:hover { background: #c40f60; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">bKash Payment</div>
        @if ($name)<p class="muted">{{ $name }}</p>@endif
        <p class="muted">Invoice {{ $invoice }}</p>
        <div class="amount">{{ $amount }} <small>BDT</small></div>
        <form method="POST" action="{{ $action }}">
            @csrf
            <button type="submit">Pay with bKash</button>
        </form>
    </div>
</body>
</html>
