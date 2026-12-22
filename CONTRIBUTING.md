# Contributing

Thank you for helping improve the Pushimo dashboard for Laravel.

- Bugs and feature ideas: open an issue first, so we can agree on the approach.
- Security problems: follow [SECURITY.md](SECURITY.md), not a public issue.

```sh
composer install
composer cs
composer analyse
composer test
```

Tests never call the real API. Do not add tests that need real credentials.

One topic per pull request, with tests, and a line in `CHANGELOG.md` under "Unreleased".
Keep the public API backward compatible within a major version.
