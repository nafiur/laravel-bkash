@extends('bkash::layouts.admin')

@section('title', 'Dynamic Charging')

@section('content')
    <div class="page-head">
        <div>
            <h1>Dynamic Charging</h1>
            <p class="sub">Service fee on payment/create · fixed / percentage / slab</p>
        </div>
    </div>

    @if (! $enabled)
        <p class="warn">Dynamic Charging is disabled (<code>BKASH_DYNAMIC_CHARGING_ENABLED</code>) or payments are off, or your bKash merchant hasn't enabled it.</p>
    @endif

    <div class="card">
        <h2 class="card-title">Create Dynamic-Charged Payment</h2>
        <form method="POST" action="{{ route('bkash.admin.dynamic-charging.store') }}" class="filters" style="margin-top:14px;">
            @csrf
            <input class="input" name="amount" type="number" step="0.01" min="0.01" placeholder="Amount" required value="{{ old('amount', 100) }}" style="max-width:110px;">
            <input class="input" name="invoice" placeholder="Invoice" required value="{{ old('invoice') }}" style="min-width:140px;">
            <input class="input" name="payer_reference" placeholder="Payer reference" value="{{ old('payer_reference') }}" style="min-width:130px;">
            <select class="select" name="fee_model">
                <option value="fixed">fixed</option>
                <option value="percentage" selected>percentage</option>
                <option value="slab">slab</option>
            </select>
            <input class="input" name="fee" type="number" step="0.01" min="0" placeholder="Fixed fee" style="max-width:100px;" value="0">
            <input class="input" name="percentage" type="number" step="0.01" min="0" placeholder="%" style="max-width:90px;" value="5">
            <input class="input" name="customer_share" type="number" step="0.05" min="0" max="1" placeholder="share" style="max-width:90px;" value="0.5" title="Customer share 0-1">
            <input class="input" name="sub_merchant_name" placeholder="Sub merchant" style="min-width:120px;">
            <button type="submit" class="btn-primary">Create Payment</button>
        </form>
    </div>
@endsection
