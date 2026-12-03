---
title: Dynamic Charging
weight: 5
---

Dynamic Charging lets a sub-merchant or service add its own fee on top of a payment. bKash has no separate endpoint for it — the package adds the fee to `payment/create` and forwards the sub-merchant metadata.

## Fee models

```php
use Nafiur\Bkash\DynamicCharging\FeeModel;

$model = FeeModel::percentage(2.5)      // 2.5%
    ->min(5)                            // minimum fee
    ->max(100);                         // maximum fee

$breakdown = Bkash::dynamicCharging()->calculate(1000, $model);

$breakdown->baseAmount();       // 1000
$breakdown->serviceFee();       // 25
$breakdown->totalAmount();      // 1025
$breakdown->customerPays();     // depends on customer share
$breakdown->merchantReceives();
```

Fixed and slab models are available too:

```php
FeeModel::fixed(15);

FeeModel::slab([
    [0, 1000, 1.5],
    [1001, 5000, 1.0],
    [5001, null, 0.5],
]);
```

## Create a dynamic payment

```php
$payment = Bkash::dynamicCharging()->create([
    'amount' => 1000,
    'invoice' => 'INV-2001',
    'callbackURL' => route('bkash.callback'),
    'fee_model' => FeeModel::percentage(2.5),
    'customer_share' => 100,       // percent of the fee paid by the customer
    'subMerchantName' => 'Vendor 42',
    'merchantAssociationInfo' => [
        'MI' => 'merchant-id',
        'MW' => 'wallet-id',
        'RF' => 'reference',
    ],
]);
```

The service fee is applied to the total and the TLV metadata is encoded automatically (tags `MI`, `MW`, `RF`).

## What bKash controls

- who actually bears/settles the service fee (customer vs merchant);
- whether the sub-merchant is allowed on your account;
- settlement and reporting.

These are defined in your merchant agreement, not by the package. The fee engine is a calculation helper, not a settlement instruction.

## Admin UI

`/bkash/admin/dynamic-charging` provides a form for creating a dynamic payment with a live fee breakdown.
