<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>bKash Admin</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f5f7; margin: 0; padding: 32px; color: #111; }
        h1 { font-size: 22px; } .sub { color: #6b7280; font-size: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin: 24px 0; }
        .stat { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .stat .value { font-size: 26px; font-weight: 800; } .stat .label { color: #6b7280; font-size: 13px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        th, td { text-align: left; padding: 10px 14px; font-size: 14px; border-bottom: 1px solid #f0f0f2; }
        th { background: #fafafa; font-size: 12px; text-transform: uppercase; color: #6b7280; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #eef2ff; color: #3730a3; }
        .badge.green { background: #e8f8ef; color: #0f766e; }
        a { color: #e2136e; text-decoration: none; font-weight: 600; }
        .warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; padding: 14px 18px; border-radius: 12px; font-size: 14px; }
    </style>
</head>
<body>
    <h1>bKash Dashboard</h1>
    <p class="sub">
        Mode: <strong>{{ $sandbox ? 'Sandbox' : 'Production' }}</strong> ·
        API version: <strong>{{ $apiVersion }}</strong> ·
        <a href="{{ route('bkash.admin.payments') }}">View all payments →</a>
    </p>

    @if (! $persistence)
        <p class="warn">
            Payment persistence is disabled. Set <code>BKASH_PERSIST_PAYMENTS=true</code> and run
            <code>php artisan vendor:publish --tag=bkash-migrations</code> + <code>migrate</code> to see live data here.
        </p>
    @endif

    <div class="grid">
        <div class="stat"><div class="value">{{ $total }}</div><div class="label">Total payments</div></div>
        <div class="stat"><div class="value">{{ $completed }}</div><div class="label">Completed</div></div>
        <div class="stat"><div class="value">{{ $unresolved }}</div><div class="label">Unresolved</div></div>
        <div class="stat"><div class="value">৳{{ number_format((float) $volume, 2) }}</div><div class="label">Completed volume</div></div>
    </div>

    <table>
        <thead>
        <tr><th>Payment</th><th>Invoice</th><th>Amount</th><th>Status</th><th>Updated</th></tr>
        </thead>
        <tbody>
        @forelse ($latest as $payment)
            <tr>
                <td>{{ $payment->payment_id }}</td>
                <td>{{ $payment->merchant_invoice_number }}</td>
                <td>৳{{ $payment->amount }}</td>
                <td><span class="badge {{ $payment->isCompleted() ? 'green' : '' }}">{{ $payment->transaction_status }}</span></td>
                <td>{{ $payment->updated_at?->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="5">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
