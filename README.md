# Laravel Cursor Usage

Fetch **Cursor IDE** plan usage, on-demand spend, and per-model events from Laravel. The package calls Cursor's dashboard JSON endpoints with your session cookie and returns a structured report you can cache, print, or render.

> **Not affiliated with Cursor or Anysphere.** There is no official personal-plan usage API. This client uses unofficial `cursor.com` dashboard JSON (`/api/usage-summary` and `/api/dashboard/get-filtered-usage-events`). Endpoints and cookie names can change without notice. Use at your own risk.

[![MIT License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/php-8.2%2B-777bb4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/laravel-11%20%7C%2012%20%7C%2013-ff2d20.svg)](https://laravel.com/)

## Requirements

- PHP 8.2+
- Laravel 11, 12, or 13

## Install

```bash
composer require eekay/laravel-cursor-usage
```

Until the package is on Packagist, require it from GitHub:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/EeKay/laravel-cursor-usage"
        }
    ],
    "require": {
        "eekay/laravel-cursor-usage": "^0.1"
    }
}
```

Publish the config if you want to edit it in your app:

```bash
php artisan vendor:publish --tag=cursor-usage-config
```

## Configure

1. Sign in at [cursor.com/dashboard](https://cursor.com/dashboard).
2. Copy the `WorkosCursorSessionToken` cookie value (browser devtools → Application → Cookies).
3. Store it as a secret. Do not commit it.

```env
CURSOR_SESSION_TOKEN=user_01ABC::eyJ...
```

The package strips a `WorkosCursorSessionToken=` prefix if you paste the full cookie pair. Treat the value like a login session: it expires, and anyone who has it can act as that Cursor user.

| Env | Default | Purpose |
| --- | --- | --- |
| `CURSOR_SESSION_TOKEN` | — | Session cookie value |
| `CURSOR_USAGE_CACHE` | `true` | Cache the normalized report |
| `CURSOR_USAGE_CACHE_TTL` | `300` | Cache lifetime in seconds |
| `CURSOR_USAGE_CACHE_KEY` | `cursor-usage.summary` | Cache key |
| `CURSOR_USAGE_TIMEOUT` | `20` | HTTP timeout |
| `CURSOR_USAGE_TIMEZONE` | app timezone | Billing-cycle label timezone |

Call `CursorUsage::forgetCache()` after you rotate the cookie.

## Usage

```php
use EeKay\CursorUsage\Facades\CursorUsage;

$report = CursorUsage::report();

if ($report->ok()) {
    $used = $report->get('plan_used');
    $limit = $report->get('plan_limit');
    $onDemandUsd = $report->get('on_demand_used'); // cents from the API, converted to USD
    $models = $report->get('models');
}

CursorUsage::report(fresh: true); // bypass cache
```

Artisan:

```bash
php artisan cursor-usage
php artisan cursor-usage --fresh
```

Blade (inline CSS, no Tailwind required):

```blade
<x-cursor-usage::card :report="\EeKay\CursorUsage\Facades\CursorUsage::report()" />
```

### What the numbers mean

- **Plan used / limit / remaining** are included-usage units from the dashboard, not dollars.
- **On-demand** amounts from the API are **cents**. The report exposes them as USD (`12.34` from `1234` cents).
- `tone_plan` / `tone_ondemand` are `ok`, `warn` (≤30% remaining), or `critical` (≤10% remaining).

## Custom token storage

By default the cookie comes from config / `.env`. Bind your own resolver to load it from the database (encrypted) or a secrets manager:

```php
use EeKay\CursorUsage\Contracts\TokenResolver;

public function register(): void
{
    $this->app->singleton(TokenResolver::class, function () {
        return new class implements TokenResolver {
            public function token(): ?string
            {
                return optional(YourSettings::query()->first())->cursor_session_token;
            }
        };
    });
}
```

## How it works

```
Laravel app
    → TokenResolver (config or your binding)
    → GET  https://cursor.com/api/usage-summary
    → POST https://cursor.com/api/dashboard/get-filtered-usage-events
         (Origin: https://cursor.com)
    → UsageReport (plan, on-demand USD, per-model events)
```

The HTTP client sends `Cookie: WorkosCursorSessionToken=…`, refuses redirects, and treats `401`/`403`, `error: not_authenticated`, or an HTML body as an expired session.

## License

[MIT](LICENSE) © EeKay

Cursor is a trademark of Anysphere, Inc. This project is unofficial and is not endorsed by Anysphere.
