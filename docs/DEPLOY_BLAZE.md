# Deploy notes — ServerByt Blaze (shared PHP) & local XAMPP

## Document root

Point the domain (or subdomain) document root to the **`public/`** folder — not the repo root.

| Environment | Docroot |
|---|---|
| ServerByt Blaze | `/home/USER/trp/public` (or account `public_html` → symlink / copy of `public`) |
| Local XAMPP | `http://localhost/trp/public/` (this repo already lives under `htdocs/trp`) |

## First install

1. Upload / clone the project (keep `app/`, `sql/`, `storage/`, `cron/`, `vendor/` outside the web root when possible; only `public/` is served).
2. Copy `.env.example.php` → `.env.php` and set DB credentials + `app_url` + `app_key`.
3. `composer install --no-dev --optimize-autoloader`
4. `php scripts/install.php` (creates DB, imports `sql/001` + `002`, sets Super Admin password)
5. Ensure `storage/**` is writable by PHP
6. Confirm login at `{app_url}/login`

Default seed user (override with `--password=`):

- Email: `admin@vimascope.local`
- Password: `Admin@12345`

## Cron (every minute)

```
* * * * * /usr/bin/php /home/USER/trp/cron/queue_worker.php >> /home/USER/trp/storage/logs/cron-queue.log 2>&1
```

Optional later:

```
*/5 * * * * /usr/bin/php /home/USER/trp/cron/reminders.php >> /home/USER/trp/storage/logs/cron-reminders.log 2>&1
```

## Apache / LiteSpeed

`public/.htaccess` rewrites all non-file requests to `index.php`.  
`mod_rewrite` (or LiteSpeed equivalent) must be enabled.

## Security checklist

- [ ] Docroot = `public/` only
- [ ] `.env.php` not web-accessible
- [ ] `app_debug` = `false` in production
- [ ] Strong `app_key` and Super Admin password
- [ ] HTTPS / SSL on the domain
- [ ] `storage/` not served publicly

## Tenant host resolution

1. Match `tenants.domain` or `tenants.subdomain` to HTTP `Host`
2. Else fall back to `default_tenant_slug` in `.env.php` (local XAMPP uses `vimascope`)

## VPS + cPanel

Same codebase. Create a subdomain/addon domain with docroot → `public/`, add the cron jobs above, larger DB as needed.
