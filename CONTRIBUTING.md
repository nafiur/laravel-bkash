# Contributing

Thanks for considering to contribute! 🎉

## Ways to help

- **Bug reports** — open an issue with the package version, Laravel version, and the smallest reproduction (code + expected vs actual). Never include real credentials.
- **Feature ideas** — check [CHANGELOG.md](./CHANGELOG.md) and the docs repo roadmap first, then open an issue describing the use case.
- **Pull requests** — bug fixes and new features are both welcome.

## Development setup

```bash
git clone https://github.com/nafiur/bkash laravel-bkash
cd laravel-bkash
composer install
```

The package is developed with [Orchestra Testbench](https://github.com/orchestral/testbench) — no Laravel app needed:

```bash
composer test       # Pest (unit + feature)
vendor/bin/pint     # code style (must pass)
composer analyse    # PHPStan level 5 (must pass)
```

## Pull request checklist

1. Add or update **Pest tests** for every behavior change — the suite must stay green.
2. Run **Pint** (`vendor/bin/pint`) and **PHPStan** (`composer analyse`) — CI enforces both.
3. Update **CHANGELOG.md** under `Unreleased`.
4. Keep public API changes documented (README section + docblocks).
5. Follow the existing style: typed properties, exceptions carrying error code + raw response, logical endpoint keys (never hardcode API paths in services).

## Design ground rules

- **Security by default**: never trust callback/webhook input; confirm money state through Execute/Query.
- **Version profiles**: services call logical endpoint keys; wire paths and key translation live in `src/Client/Versions/`.
- **Opt-in surface**: features that add routes, pages or DB writes stay behind config flags.

## Security issues

Please see [SECURITY.md](./SECURITY.md) — do not open public issues for vulnerabilities.
