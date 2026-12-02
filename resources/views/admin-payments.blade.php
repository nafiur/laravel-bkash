<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>bKash Payments</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f5f7; margin: 0; padding: 32px; color: #111; }
        h1 { font-size: 22px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        th, td { text-align: left; padding: 10px 14px; font-size: 14px; border-bottom: 1px solid #f0f0f2; }
        th { background: #fafafa; font-size: 12px; text-transform: uppercase; color: #6b7280; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #eef2ff; color: #3730a3; }
        .badge.green { background: #e8f8ef; color: #0f766e; }
        .pagination { margin-top: 16px; } .pagination a { color: #e2136e; text-decoration: none; font-weight: 600; margin-right: 8px; }
    </style>
</head>
<body>
    <h1>Payments</h1>
    <table>
        <thead>
        <tr><th>Payment</th><th>TrxID</th><th>Invoice</th><th>Amount</th><th>Status</th><th>Updated</th></tr>
        </thead>
        <tbody>
        @forelse ($payments as $payment)
            <tr>
                <td>{{ $payment->payment_id }}</td>
                <td>{{ $payment->trx_id }}</td>
                <td>{{ $payment->merchant_invoice_number }}</td>
                <td>৳{{ $payment->amount }}</td>
                <td><span class="badge {{ $payment->isCompleted() ? 'green' : '' }}">{{ $payment->transaction_status }}</span></td>
                <td>{{ $payment->updated_at?->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="6">No payments recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">@if (method_exists($payments, 'links')){{ $payments->links() }}@endif</div>
</body>
</html>
