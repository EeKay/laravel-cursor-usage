# Contributing

Issues and pull requests are welcome.

## Setup

```bash
composer install
vendor/bin/phpunit
```

## Guidelines

- Keep the package free of app-specific models (no `User`, no dashboard product names).
- Token lookup belongs in a `TokenResolver`, not in HTTP client code.
- Add a failing test for bug fixes when you can fake the HTTP responses with `Http::fake()`.
- Do not add scraping of HTML dashboards; stick to JSON endpoints.

This project is MIT licensed. By contributing you agree your work is released under the same license.
