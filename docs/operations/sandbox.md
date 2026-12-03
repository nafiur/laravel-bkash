---
title: Sandbox
weight: 5
---

## Credentials

bKash sandbox credentials are issued separately from production. Put them in `.env`:

```env
BKASH_SANDBOX=true
BKASH_APP_KEY=...
BKASH_APP_SECRET=...
BKASH_USERNAME=...
BKASH_PASSWORD=...
BKASH_CALLBACK_URL="${APP_URL}/bkash/callback"
```

## Verify

```bash
php artisan bkash:health --live
```

## Test flow

1. Create a payment.
2. Redirect to `bkashURL`.
3. Log in with a sandbox bKash account.
4. Approve the payment.
5. Confirm the callback executes safely.
6. Query the payment and check `Completed`.

## Sandbox limitations

- Some products are not available or behave differently in sandbox.
- Settlement and fees are simulated.
- Dynamic Charging sub-merchant rules may differ.
- Recurring product enablement may not exist in sandbox.

Never use sandbox keys in production. Never use production keys on a local machine.

## Real sandbox smoke test

The package is regularly smoke-tested against bKash sandbox:

- Dynamic Charging create with a service fee;
- payment create → callback → execute → `Completed`;
- agreement create with `mode=0000`;
- `bkash:reconcile` with zero mismatches.

If a sandbox call fails, check `bkash_logs` / the log channel for the correlation id and bKash `statusCode`.
