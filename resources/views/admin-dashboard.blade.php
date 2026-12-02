@extends('bkash::layouts.admin')

@section('title', 'bKash Dashboard')
@section('topbar-title', 'Overview')

@section('topbar-actions')
    <a href="{{ route('bkash.admin.payments') }}" class="btn-primary">All Transactions</a>
@endsection

@push('styles')
<style>
    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
    .kpi-card { margin-bottom: 0; transition: transform .15s, box-shadow .15s; }
    .kpi-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
    .kpi-label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); font-weight: 500; }
    .dot { width: 7px; height: 7px; border-radius: 999px; display: inline-block; }
    .dot.amber { background: var(--amber); }
    .dot.green { background: var(--green); }
    .dot.orange { background: var(--orange); }
    .kpi-value { font-size: 28px; font-weight: 700; letter-spacing: -0.025em; margin: 14px 0 8px; }
    .kpi-foot { font-size: 12px; color: var(--green); font-weight: 500; }
    .kpi-foot.muted { color: var(--muted); }
    .progress { width: 100%; height: 6px; background: #eef2f6; border-radius: 999px; overflow: hidden; margin-top: 12px; }
    .progress > span { display: block; height: 100%; border-radius: 999px; }

    .mid-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 20px; }
    .mid-grid .card { margin-bottom: 0; }
    .chart-wrap { position: relative; width: 100%; }
    .chart-tooltip {
        position: absolute; background: #fff; border: 1px solid var(--border);
        box-shadow: var(--shadow-md); border-radius: 10px; padding: 8px 12px;
        font-size: 12px; pointer-events: none; display: none; min-width: 124px;
    }
    .chart-tooltip strong { display: block; margin-bottom: 4px; color: var(--text); }
    .cash-total { font-size: 28px; font-weight: 700; letter-spacing: -0.025em; margin: 6px 0 4px; }
    .cash-sub { font-size: 12px; color: var(--muted); margin-bottom: 22px; }
    .flow-row { margin-bottom: 18px; }
    .flow-top { display: flex; justify-content: space-between; align-items: flex-end; gap: 8px; }
    .flow-amount { font-size: 16px; font-weight: 700; padding-left: 10px; border-left: 3px solid var(--green); }
    .flow-amount.out { border-left-color: var(--red); }
    .flow-amount small { display: block; font-size: 11px; font-weight: 400; color: var(--muted); margin-top: 2px; }
    .flow-pct { font-size: 12px; color: var(--muted); }

    .table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; flex-wrap: wrap; }
    .search-box {
        display: flex; align-items: center; gap: 8px; border: 1px solid var(--border);
        border-radius: 9px; padding: 7px 12px; width: 280px; max-width: 100%; background: #fff;
    }
    .search-box input { border: none; outline: none; width: 100%; font-size: 13px; color: var(--text); }

    @media (max-width: 1080px) {
        .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .mid-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 720px) { .kpi-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    @php
        $completionRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0;
        $totalFlow = $volume + $refundedVolume;
        $inPct = $totalFlow > 0 ? round(($volume / $totalFlow) * 100) : 100;
        $outPct = $totalFlow > 0 ? (100 - $inPct) : 0;

        $maxChart = max(100, (float) max(array_merge($chartInflow, $chartOutflow, [0])));
        $w = 640; $h = 210; $padL = 52; $padR = 16; $padT = 16; $padB = 28;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $count = max(1, count($chartLabels));
        $stepX = $count > 1 ? $plotW / ($count - 1) : $plotW;

        $toPoints = function (array $vals) use ($padL, $padT, $plotH, $stepX, $maxChart): array {
            $pts = [];
            foreach ($vals as $idx => $v) {
                $x = round($padL + ($idx * $stepX), 1);
                $y = round($padT + $plotH - (($v / $maxChart) * $plotH), 1);
                $pts[] = [$x, $y, $v];
            }
            return $pts;
        };

        $inPts = $toPoints($chartInflow);
        $outPts = $toPoints($chartOutflow);
        $toPath = fn (array $pts) => implode(' ', array_map(fn ($p, $i) => ($i === 0 ? 'M' : 'L') . "{$p[0]},{$p[1]}", $pts, array_keys($pts)));
        $inLine = $toPath($inPts);
        $outLine = $toPath($outPts);
        $baseY = $padT + $plotH;
        $inArea = $inLine . " L{$inPts[count($inPts)-1][0]},{$baseY} L{$inPts[0][0]},{$baseY} Z";
        $outArea = $outLine . " L{$outPts[count($outPts)-1][0]},{$baseY} L{$outPts[0][0]},{$baseY} Z";
    @endphp

    <div class="page-head">
        <div>
            <h1>bKash Dashboard</h1>
            <p class="sub">Tokenized Checkout overview, cash flow, and recent payment activity.</p>
        </div>
        <span class="pill">Last 6 Months</span>
    </div>

    @if (! $persistence)
        <div class="warn">
            Payment persistence is disabled. Set <code>BKASH_PERSIST_PAYMENTS=true</code> and run
            <code>php artisan vendor:publish --tag=bkash-migrations</code> + <code>migrate</code> to see live data here.
        </div>
    @endif

    <section class="kpi-grid">
        <div class="card kpi-card">
            <div class="kpi-label"><span class="dot amber"></span> Total Payments</div>
            <div class="kpi-value tabular">{{ number_format($total) }}</div>
            <div class="kpi-foot muted">All recorded checkouts</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label"><span class="dot green"></span> Completed</div>
            <div class="kpi-value tabular">{{ number_format($completed) }}</div>
            <div class="kpi-foot">{{ $completionRate }}% success rate</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label"><span class="dot orange"></span> Unresolved</div>
            <div class="kpi-value tabular">{{ number_format($unresolved) }}</div>
            <div class="kpi-foot muted">Initiated or Authorized</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label">Completed Volume</div>
            <div class="kpi-value tabular">৳{{ number_format((float) $volume, 2) }}</div>
            <div class="progress">
                <span style="width: {{ $completionRate }}%; background: var(--dark-btn);"></span>
            </div>
        </div>
    </section>

    <section class="mid-grid">
        <div class="card">
            <div class="card-head">
                <h2 class="card-title">Transaction History</h2>
                <span class="pill" style="font-weight:500;">Inflow vs Refunds</span>
            </div>
            <div class="chart-wrap">
                <svg viewBox="0 0 {{ $w }} {{ $h }}" style="width:100%; height:auto; display:block;">
                    <defs>
                        <linearGradient id="gradIn" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#16a34a" stop-opacity="0.35"/>
                            <stop offset="100%" stop-color="#16a34a" stop-opacity="0.02"/>
                        </linearGradient>
                        <linearGradient id="gradOut" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#dc2626" stop-opacity="0.30"/>
                            <stop offset="100%" stop-color="#dc2626" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>

                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                        @php $y = round($padT + $plotH - ($tick * $plotH), 1); @endphp
                        <line x1="{{ $padL }}" y1="{{ $y }}" x2="{{ $w - $padR }}" y2="{{ $y }}" stroke="#eef2f6" stroke-dasharray="3 3"/>
                        <text x="{{ $padL - 8 }}" y="{{ $y + 4 }}" text-anchor="end" font-size="10" fill="#94a3b8">৳{{ number_format($maxChart * $tick, 0) }}</text>
                    @endforeach

                    <path d="{{ $inArea }}" fill="url(#gradIn)"/>
                    <path d="{{ $outArea }}" fill="url(#gradOut)"/>
                    <path d="{{ $inLine }}" fill="none" stroke="#16a34a" stroke-width="2.2"/>
                    <path d="{{ $outLine }}" fill="none" stroke="#dc2626" stroke-width="2.2"/>

                    @foreach ($chartLabels as $idx => $label)
                        <text x="{{ $inPts[$idx][0] }}" y="{{ $h - 6 }}" text-anchor="middle" font-size="11" fill="#64748b">{{ $label }}</text>
                        <circle cx="{{ $inPts[$idx][0] }}" cy="{{ $inPts[$idx][1] }}" r="4.5" fill="#16a34a" class="chart-dot" style="cursor:pointer;"
                            data-label="{{ $label }}" data-in="৳{{ number_format($inPts[$idx][2], 2) }}" data-out="৳{{ number_format($outPts[$idx][2], 2) }}"/>
                        <circle cx="{{ $outPts[$idx][0] }}" cy="{{ $outPts[$idx][1] }}" r="3.5" fill="#dc2626"/>
                    @endforeach
                </svg>
                <div class="chart-tooltip" id="chartTooltip"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2 class="card-title">Cash Flow</h2>
                <a href="{{ route('bkash.admin.payments') }}" class="link-muted">View more</a>
            </div>
            <div class="cash-total tabular">৳{{ number_format((float) $netVolume, 2) }}</div>
            <div class="cash-sub">Net settled volume (completed minus refunds)</div>

            <div class="flow-row">
                <div class="flow-top">
                    <div class="flow-amount tabular">
                        ৳{{ number_format((float) $volume, 2) }}
                        <small>Completed payments</small>
                    </div>
                    <span class="flow-pct">{{ $inPct }}% money in</span>
                </div>
                <div class="progress"><span style="width: {{ $inPct }}%; background: #16a34a;"></span></div>
            </div>

            <div class="flow-row" style="margin-bottom:0;">
                <div class="flow-top">
                    <div class="flow-amount out tabular">
                        ৳{{ number_format((float) $refundedVolume, 2) }}
                        <small>Completed refunds</small>
                    </div>
                    <span class="flow-pct">{{ $outPct }}% money out</span>
                </div>
                <div class="progress"><span style="width: {{ $outPct }}%; background: #dc2626;"></span></div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="table-toolbar">
            <h2 class="card-title">Recent Payments</h2>
            <div style="display:flex; gap:10px; align-items:center;">
                <label class="search-box">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="tableSearch" placeholder="Search payment or invoice...">
                </label>
                <a href="{{ route('bkash.admin.payments') }}" class="btn-primary">View All →</a>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table id="paymentsTable">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>TrxID</th>
                        <th>Invoice</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($latest as $payment)
                    @php
                        $st = strtolower((string) $payment->transaction_status);
                        $badgeClass = $st === 'completed' ? 'green' : (in_array($st, ['failed', 'cancelled'], true) ? 'red' : 'amber');
                    @endphp
                    <tr>
                        <td class="mono">{{ $payment->payment_id }}</td>
                        <td class="mono">{{ $payment->trx_id ?: '—' }}</td>
                        <td>{{ $payment->merchant_invoice_number ?: '—' }}</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $payment->transaction_status }}</span></td>
                        <td style="color:var(--muted);">{{ $payment->updated_at?->diffForHumans() }}</td>
                        <td class="tabular" style="text-align:right; font-weight:600;">৳{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:28px;">No payments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.getElementById('tableSearch')?.addEventListener('input', function (e) {
        const q = e.target.value.toLowerCase();
        document.querySelectorAll('#paymentsTable tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    const tooltip = document.getElementById('chartTooltip');
    document.querySelectorAll('.chart-dot').forEach(dot => {
        dot.addEventListener('mouseenter', function () {
            if (!tooltip) return;
            tooltip.innerHTML = `<strong>${this.dataset.label}</strong><div style="color:#16a34a;">In: ${this.dataset.in}</div><div style="color:#dc2626;">Out: ${this.dataset.out}</div>`;
            tooltip.style.display = 'block';
            tooltip.style.left = Math.min(this.getBoundingClientRect().left - this.closest('.chart-wrap').getBoundingClientRect().left + 10, 460) + 'px';
            tooltip.style.top = '18px';
        });
        dot.addEventListener('mouseleave', () => { if (tooltip) tooltip.style.display = 'none'; });
    });
</script>
@endpush
