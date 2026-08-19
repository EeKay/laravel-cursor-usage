# Security policy

This package talks to an **unofficial** Cursor dashboard HTTP API using a session cookie. Treat `CURSOR_SESSION_TOKEN` as a secret equivalent to being logged in as that Cursor user.

## Reporting a vulnerability

Please open a private GitHub security advisory on [EeKay/laravel-cursor-usage](https://github.com/EeKay/laravel-cursor-usage), or email the maintainer via GitHub. Do not file a public issue for cookie leakage or auth bypass reports.

## Do not

- Commit session cookies, `.env` files, or HAR captures that include `WorkosCursorSessionToken`.
- Log the raw cookie value.
- Use this package to access someone else's Cursor account.
