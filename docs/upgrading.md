---
title: Upgrading
weight: 5
---

## Within v1

Patch and minor releases are backwards compatible. Update the lock file:

```bash
composer update nafiur/laravel-bkash
```

Re-publish config/views only if you want the newest defaults:

```bash
php artisan vendor:publish --tag=bkash-config --force
php artisan vendor:publish --tag=bkash-views --force
```

## From another bKash package

The package can import data from `theihasan/laravel-bkash` and `polashmahmud/bkash`:

```bash
php artisan bkash:migrate-data --from=polashmahmud
```

It performs a collision-safe rename, maps keys, reports counts and preserves the source tables.

## From an older version profile

`BKASH_API_VERSION=v2` is the default. The legacy `v1.2.0-beta` profile remains available for older integrations. New projects should use v2.

## Breaking changes

Breaking changes are documented in `CHANGELOG.md` and only ship in a new major version. See the package repository for the full history.
