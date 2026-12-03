---
title: Changelog
weight: 6
---

The canonical changelog lives in the package repository:

- [CHANGELOG.md](https://github.com/nafiur/laravel-bkash/blob/main/CHANGELOG.md)

## Unreleased highlights

- Per-feature toggles with `FEATURE_DISABLED`.
- Dynamic Charging fee engine and sub-merchant TLV metadata.
- Recurring payment service.
- `bkash:production-check`.
- Auto `view-bkash-admin` gate (`is_admin` optional).
- Database audit log (`bkash_logs`).
- `bkash:migrate-data`.
- Premium admin pages: agreements, recurring, dynamic charging, webhooks, request logs.
- Laravel 13 support.
- Safe `http.retry` wiring.
- README “Limits & bKash-side requirements”.
- Docs source in `docs/` plus a Spatie-style Laravel docs app (versioned releases, search, `llms.txt`, static export for Cloudflare Pages).

## Versioning

This project follows [Semantic Versioning](https://semver.org/). Breaking changes only ship in a major release.
