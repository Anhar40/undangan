# INVITE — Digital Wedding Invitation Platform

INVITE is a Laravel-based digital wedding invitation platform with separate Admin and Customer workflows, template-driven invitation rendering, Midtrans Core API payments, Google OAuth authentication, and public guest-facing invitation pages.

This repository has been prepared for a PostgreSQL + Cloudinary + Vercel deployment model while preserving existing application behavior.

## Tech Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Database:** PostgreSQL (primary)
- **Media storage:** Cloudinary (primary for user/app-managed media)
- **Frontend:** Blade, vanilla JavaScript, Tailwind CSS v4, Vite
- **Auth:** Laravel session auth + Google OAuth (Socialite)
- **Payments:** Midtrans Core API + webhook verification
- **Hosting target:** Vercel (serverless PHP runtime)

## Key Features

- Admin: dashboard, customer management, invitation management, template management, music management, transactions, vouchers, settings
- Customer: dashboard, invitation creation/editing, template selection, preview, activation/payment, guest management, RSVP, greetings, digital gifts, gallery, music, events, stories, family information
- Public: `/u/{slug}` invitation pages, guest personalization (`?to=`), RSVP, greetings, digital gifts, media, OG metadata
- Payments: Midtrans Core API charge, webhook signature verification, amount verification, idempotent processing, activation only after verified payment

## Local Installation

### Prerequisites

- PHP 8.2+ with extensions required by Laravel and PostgreSQL (`pdo_pgsql`, `pgsql`)
- Composer 2.x
- Node.js 20+ and npm
- PostgreSQL 14+ (or compatible managed PostgreSQL)

### Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure `.env` (see below), then:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev
php artisan serve
```

For the all-in-one local dev process (serve, queue listener, pail, Vite):

```bash
composer dev
```

## Environment Configuration

Copy `.env.example` to `.env` and set values for your environment. **Never commit `.env` or secrets.**

### Core

- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`
- `APP_TIMEZONE` (default `Asia/Makassar`)
- `APP_CANONICAL_URL` — the one host used by canonical links, `og:url` and the sitemap. Defaults to `APP_URL`. Set it to the domain that should rank (for example the `www` variant) when several hosts serve the app.
- `APP_ALTERNATE_HOSTS` — comma separated extra hosts (preview deployments) whose URLs are rewritten to the canonical origin.

### SEO

- `robots.txt` and `/sitemap.xml` are served by the app. The sitemap lists only indexable pages: the home page, the template catalog and published invitations.
- Template demo pages (`/templates/{slug}/sample`) are deliberately `noindex`; they are previews for prospective customers.
- Home, catalog and invitations carry canonical, Open Graph, Twitter card and JSON-LD (`Organization`, `WebSite`, `FAQPage`, `BreadcrumbList`, `Offer`, `ItemList`).
- After deploying a new domain, verify it in Google Search Console and submit `/sitemap.xml`.

### PostgreSQL

Primary database is PostgreSQL.

- `DB_CONNECTION=pgsql`
- `DATABASE_URL=postgres://...` (recommended for managed/Vercel environments)
- Or discrete vars: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`

For local development, create a PostgreSQL database and run migrations:

```bash
php artisan migrate --seed
```

### Cloudinary

Cloudinary is the primary media storage for user/app-managed uploads.

- `CLOUDINARY_URL=cloudinary://<key>:<secret>@<cloud_name>`
- `FILESYSTEM_DISK=cloudinary`

The application stores Cloudinary secure URLs in media fields and supports upload/delete/URL resolution through `App\Services\Storage\MediaStorageService`. Legacy local `/storage/...` paths remain resolvable for compatibility, but production should use Cloudinary.

### Google OAuth

- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `GOOGLE_REDIRECT_URI=${APP_URL}/auth/google/callback`

Configure the same redirect URI in Google Cloud Console.

### Midtrans Core API

- `MIDTRANS_SERVER_KEY` (server-side only)
- `MIDTRANS_CLIENT_KEY`
- `MIDTRANS_IS_PRODUCTION=true|false`
- `MIDTRANS_NOTIFICATION_URL=${APP_URL}/payment/notification`
- `MIDTRANS_PAYMENT_TYPE`
- `MIDTRANS_EXPIRY_MINUTES`

**Security:** The server key must never be exposed to browser/Vite/frontend code. Webhook activation is performed only after signature, order/amount, and idempotency verification.

### Sessions / Cache / Queue

For serverless/Vercel, avoid persistent local file assumptions:

- `SESSION_DRIVER=database` (recommended with external PostgreSQL) or a managed session store
- `CACHE_STORE=database` (recommended) or a managed cache
- `QUEUE_CONNECTION=sync` (safe default without workers) or a managed queue
- `FILESYSTEM_DISK=cloudinary`

## Database Migration

The app is configured for PostgreSQL by default.

```bash
php artisan migrate --seed
```

Notes:

- Migrations have been audited/fixed for PostgreSQL compatibility where identified (including active-expiry backfill).
- `phpunit.xml` defaults to PostgreSQL `undangan_digital_test` for tests.
- Do not run destructive operations against production data without explicit approval.

## Frontend Build

```bash
npm install
npm run build
```

Vite output is generated in `public/build`.

## Running Tests

Create the PostgreSQL test database configured in `phpunit.xml` (`undangan_digital_test` by default), then:

```bash
php artisan test
```

Focused examples:

```bash
php artisan test --testsuite=Feature
php artisan test --filter=SecurityTest
```

## Vercel Deployment

The app is deployed as a **Vercel container** (FrankenPHP + Caddy). The
community `vercel-php` serverless runtime no longer boots on Vercel's current
Rust/Node bootstrap (`ERR_MODULE_NOT_FOUND: launcher.launcher`), so the legacy
`api/index.php` function is only kept for other serverless hosts.

Deployment files:

- `Dockerfile` — multi-stage build (Vite assets, Composer dependencies, FrankenPHP)
- `Caddyfile` — serves `public/` and routes requests to `public/index.php`
- `vercel.json` — container service, `sin1` region, and catch-all rewrite
- `.dockerignore` — keeps `.env`, `vendor`, `node_modules`, and caches out of the image
- `api/index.php` — legacy serverless entrypoint, unused by Vercel now

### Required Vercel Environment Variables

Set these in Vercel Project Settings (values only, no secrets in repo):

- `APP_NAME`, `APP_ENV=production`, `APP_KEY`, `APP_DEBUG=false`, `APP_URL=https://your-domain`
- `APP_CANONICAL_URL=https://www.your-domain` (the host that should rank)
- `APP_ALTERNATE_HOSTS=your-project.vercel.app` (preview host)
- `APP_TIMEZONE=Asia/Makassar`
- `DB_CONNECTION=pgsql`
- `DATABASE_URL` (managed PostgreSQL connection string)
- `DB_SSLMODE=require` (or as required by provider)
- `CLOUDINARY_URL`
- `FILESYSTEM_DISK=cloudinary`
- `SESSION_DRIVER=database` (or managed alternative)
- `SESSION_SECURE_COOKIE=true`
- `CACHE_STORE=database` (or managed alternative)
- `QUEUE_CONNECTION=sync` (or managed queue)
- `LOG_CHANNEL=stderr`
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, `MIDTRANS_NOTIFICATION_URL`, `MIDTRANS_PAYMENT_TYPE`, `MIDTRANS_EXPIRY_MINUTES`

### Deployment Steps

1. Push repository to GitHub (without secrets).
2. Import the project in Vercel; `vercel.json` declares the container service and Vercel builds `Dockerfile`.
3. Configure environment variables above (runtime values are not baked into the image).
4. Deploy. Vercel builds the image and routes every request to the container.
5. Run migrations against the production PostgreSQL database from a trusted environment/CI with access to production env vars:

   ```bash
   php artisan migrate --force
   ```

6. Configure Midtrans notification URL to `https://your-domain/payment/notification`.
7. Configure Google OAuth redirect URI to `https://your-domain/auth/google/callback`.
8. Verify public invitation pages, login/OAuth, admin/customer flows, uploads, and payment webhook.

### Container Limitations / Notes

- **Filesystem is ephemeral.** Do not rely on local persistent storage. User/app media should go to Cloudinary; sessions/cache should use database or managed services.
- **No persistent queue worker.** `QUEUE_CONNECTION=sync` is the safest default unless using a managed queue/worker outside Vercel.
- **Scheduler/cron.** Vercel cron or external cron is required for scheduled commands. `invitation:expire-previews` should be scheduled externally if needed.
- **Cold starts / execution limits.** Keep requests efficient; large media processing and long jobs should be offloaded.
- **Runtime region.** `vercel.json` pins the container to `sin1` (Singapore) so it sits next to the `ap-southeast-1` Neon database. A cross-region database costs ~250 ms per query and a page issues ~20 of them. Keep the project's Function Region on `sin1` as well.
- **Caches.** `event`, `route`, and `view` caches are built into the image; config is intentionally not cached so runtime environment variables are honored.
- **Legacy `vercel-php` runtime removed.** Do not re-add the `vercel-php` function to `vercel.json`; it fails on invocation with `ERR_MODULE_NOT_FOUND: launcher.launcher`.

## Live Chat

The floating WhatsApp + AI chat widget lives in
`resources/views/components/site/floating-actions.blade.php` and is included by
the public and customer layouts. It is **not** injected into invitation pages,
so template markup stays untouched.

- **Admin panel → Live Chat** (`/admin/chat`) sets the widget on/off, the
  WhatsApp number, welcome/fallback messages, per-visitor message and token
  budgets, and the instant-answer FAQ list.
- **Admin panel → Provider AI** (`/admin/chat/providers`) stores one or more
  providers. Only the `openai_compatible` wire format is implemented, which
  covers [OI], OpenRouter, Groq, DeepSeek, Together and any gateway that speaks
  the same API: set `base_url` + `model`.
- API keys are stored with the `encrypted` cast (they need a stable `APP_KEY`)
  and are never rendered in HTML or sent to the browser.
- Providers are tried in `priority` order; a failing provider falls through to
  the next one. "Tes" runs a one-token connection check.
- The model only receives a compact, cached brief built from the database
  (`ChatContextBuilder`): site identity, template names/prices/features, the
  preview and payment flow, and the admin FAQ. It never sees customer data.
- Guard rails: a locked system prompt, an output check that rejects any rupiah
  amount missing from the context, 6-message history, `max_tokens` 400, an FAQ
  cache that answers without a provider call, and per-visitor budgets.
- Endpoint: `POST /chat/message`, rate limited to 10 requests/minute per IP with
  a honeypot field.

## Static Assets & Cache Busting

`/assets/*` is served with `Cache-Control: public, max-age=604800`. That keeps
repeat visits fast, but an unversioned URL would keep an old stylesheet for a
week after a deploy (HTML is never cached, so new markup would render with stale
CSS).

- Use `App\Support\Asset::url('assets/site/css/site.css')` in Blade instead of
  `asset(...)` for the site's own CSS, JS and brand images. It appends
  `?v=<first 8 chars of sha1_file>`, so a changed file gets a new URL and
  unchanged files stay cached.
- `og:image` and other crawler-facing URLs stay unversioned on purpose.
- The hash is computed once per request (`Asset::flush()` exists as a test seam).
- Template assets under `assets/templates/**` are static and never versioned.

### Social share image

`public/assets/site/img/og-default.png` is generated, not hand-drawn. Regenerate
it after a rebrand with:

```bash
php tools/generate-og-image.php
```

The script draws a 1200x630 card from the site palette (warm paper, gold
hairlines, serif headline) and needs the GD extension with FreeType plus the
Georgia/Segoe UI system fonts. `tests/Unit/OgImageTest.php` guards the size and
the 1200x630 contract.

## Cloudinary Notes

- Uploads are handled through `App\Services\Storage\MediaStorageService`.
- Stored media values may be Cloudinary secure URLs (new) or legacy local relative paths.
- URL resolvers in models/services/views handle both `http(s)` URLs and legacy local paths.
- Replacing/deleting media attempts Cloudinary deletion for Cloudinary URLs; local legacy paths are deleted from local public disk when applicable.

## Troubleshooting

- **DB connection errors:** verify `DATABASE_URL`/DB vars, SSL mode, and PostgreSQL reachability from Vercel.
- **Uploads fail on Vercel:** confirm `CLOUDINARY_URL` and `FILESYSTEM_DISK=cloudinary`.
- **500 on Vercel boot:** check function logs for missing APP_KEY, DB connection, writable `/tmp`, or missing vendor/build artifacts.
- **Sessions/logins not persisting:** use database/managed session driver; avoid file sessions on serverless.
- **Midtrans webhook not activating:** verify notification URL, signature key, amount match, idempotency, and server logs.
- **Google OAuth redirect mismatch:** ensure exact redirect URI matches Google Console and `GOOGLE_REDIRECT_URI`.
- **Legacy local media missing:** pre-Cloudinary local files are not available on Vercel unless migrated to Cloudinary.

## Security

- Do not commit `.env` or credentials.
- Keep Midtrans server key server-side only.
- Validate uploads server-side; enforce ownership/policy checks.
- Payment activation is webhook-verified and idempotent.

## License

Proprietary/internal project unless otherwise specified.
