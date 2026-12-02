# Pluto — سامانه خبری پلوتون

Enterprise multi-site news management platform.

**Stack:** PHP 8.4 · Laravel 13 · Filament 5 · MySQL/SQLite · Spatie Permission/Activitylog/Backup

## Current status

**Each stage has its own PR — merge in order.**

This branch = **STAGE 5 form builder** (on top of Stages 1–4).

Stage 5 adds:
- Dynamic form builder (fields, steps, conditional visibility)
- Submission storage + authorized CSV export
- Upload fields via private media pipeline

Tests on this branch: `php artisan test` → **40 passed**

## Docs

Start at [`DOCUMENTATION/00-README.md`](DOCUMENTATION/00-README.md).  
Owner decisions: [`DOCUMENTATION/29-OWNER-DECISIONS-LOG.md`](DOCUMENTATION/29-OWNER-DECISIONS-LOG.md).

## Local setup (dev)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # or configure MySQL
php artisan migrate --seed
php artisan serve
```

Admin panel: `/admin`

Default seeded Super Admin (change immediately):

- Mobile: `09120000000` (or `SEED_SUPER_ADMIN_MOBILE`)
- Email: `admin@pluto.test`
- Password: `ChangeMe!23456` (or `SEED_SUPER_ADMIN_PASSWORD`)

### Full demo dataset (QA)

For a populated system (regional sites, managers / editors / journalists, articles in every workflow status, media, forms, pages, menus, metrics):

```bash
php artisan db:seed --class=DemoContentSeeder
# or: SEED_DEMO_CONTENT=true php artisan migrate --seed
```

All demo accounts share `SEED_DEMO_PASSWORD` (default `DemoPass1234`).  
Examples: platform admin `09121111111`, Tehran regional admin `09122000101`, Tehran editor-in-chief `09122000102`.  
Inactive `09129999991` / blocked `09129999992` are included for edge-case checks.

OTP in local/test uses `OTP_SMS_DRIVER=log` and testing code `123456`.

## Tests

```bash
php artisan test
```
