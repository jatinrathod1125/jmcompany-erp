# JM Company — Smart Business ERP

Multi-tenant ERP SaaS for bakery, cafe, restaurant, salon, kirana and pharmacy.
Every business signs up, gets its own URL (`/tea-post-cafe`), and runs billing,
menu, CRM, inventory and reports from one dashboard. **65 modules planned,
built phase by phase.**

![JM Company](public/images/logo.webp)

**Live demo:** https://jmcompany-erp.vercel.app **

| Account | Email | Password |
|---|---|---|
| Tea Post Cafe owner (`/tea-post-cafe`, one-click demo) | `cafe@jmcompany.in` | `password` |
| JM Salon owner (`/jm-salon`) | `salon@jmcompany.in` | `password` |
| Super admin | `admin@jmcompany.in` | `password` |

Only these two demo tenants are seeded (Tea Post Cafe + JM Salon).
Sample menu PDFs for trying AI Menu Import are in `public/demo/*.pdf`.

## Screenshots

![Landing](screenshots/01-landing.png)
![Dashboard](screenshots/02-dashboard.png)
![Setup Wizard](screenshots/03-wizard.png)
![Super Admin](screenshots/04-admin.png)
![Products](screenshots/05-products.png)
![AI Menu Import](screenshots/06-ai-import.png)
![POS Billing](screenshots/07-pos.png)
![Kitchen Display](screenshots/08-kitchen.png)
![Invoice Designer](screenshots/09-invoice-designer.png)
![Invoices](screenshots/10-invoices.png)
![Customers](screenshots/11-customers.png)
![CRM Campaigns](screenshots/12-crm.png)
![Inventory Stock](screenshots/13-inventory.png)
![Purchase Orders](screenshots/14-purchase.png)
![Staff Payroll](screenshots/15-payroll.png)
![Sales Report](screenshots/16-reports.png)
![Analytics](screenshots/17-analytics.png)
![Public Storefront](screenshots/18-storefront.png)

## Tech stack

- **Laravel 12** (Blade) + **Tailwind CSS** + **jQuery** + **Alpine.js**
- **Chart.js** dashboard graphs, **SweetAlert2** toasts/confirms
- Single-database multi-tenancy: `tenant_id` scoping + slug middleware
  (roadmap: [stancl/tenancy](https://tenancyforlaravel.com) for DB-per-tenant)
- Roles & permissions matrix (`app/Support/Permissions.php`): Owner all,
  Manager most (no subscription/backup/payroll-pay/settings change),
  Cashier billing/orders/invoices/customer view, Kitchen kitchen/KOT only.
  Routes use `permission:` middleware, sidebar hides no-access modules,
  manager can never create/promote/edit an owner. Matrix page: `/{slug}/roles`
- Deployed on Vercel Container Runtime (`Dockerfile.vercel`), SQLite demo DB

> This repo is a Laravel **app overlay**: the Docker image creates a fresh
> Laravel 12 skeleton and copies these app files over it. For local setup:
> `composer create-project laravel/laravel jmcompany`, copy `app/ database/
> resources/ routes/ bootstrap/ public/` over it, then
> `php artisan migrate --seed && npm install && npm run build && php artisan serve`.

## Deployment env vars (Vercel)

Set these in **Vercel → Project → Settings → Environment Variables**
(Production + Preview), then redeploy:

| Var | Value | Why |
|---|---|---|
| `APP_KEY` | **Required.** `base64:` + 44 chars, generate once with `php artisan key:generate --show` | Sessions use the cookie driver, so the session cookie (holding the CSRF token) is encrypted with `APP_KEY`. It must be **identical across deploys and instances** — if each cold start generates its own key, the next instance cannot decrypt the cookie, starts an empty session, and every form POST (demo login included) fails with **419 Page Expired**. Never commit it; rotating it logs everyone out. |
| `APP_URL` / `ASSET_URL` | `https://jmcompany-erp.vercel.app` | Correct HTTPS URLs behind Vercel's proxy |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | No debug pages in production |
| `SESSION_SECURE_COOKIE` | `true` (Docker default) | Session cookie only over HTTPS; set `false` only for plain-HTTP local runs of the image |
| `GEMINI_API_KEY` etc. | optional, see AI section below | AI menu import |
| `SEED_DEMO` | **`true` required to keep the live demo** | Demo tenants/users and the one-click demo login seed/work ONLY when `SEED_DEMO=true`. Without it only subscription plans seed (plus super admin if `SUPER_ADMIN_PASSWORD` is set), so a production install never gets known-password demo accounts. **Parent/operator: set `SEED_DEMO=true` on Vercel or the demo tenants (Tea Post Cafe + JM Salon) and demo login disappear on the next cold start.** |
| `SUPER_ADMIN_PASSWORD` | strong password (production) | Super admin (`admin@jmcompany.in`) password. Re-seeding rotates it to this value. Without it, the fallback `password` is demo-only (`SEED_DEMO=true`). |
| `DATABASE_URL` | optional Postgres URL (e.g. Neon, include `?sslmode=require`) | When set, the container uses `DB_CONNECTION=pgsql` + `DB_URL=$DATABASE_URL` and data survives cold starts. Unset = ephemeral SQLite. An explicitly set `DB_CONNECTION`/`DB_URL` always wins. |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | optional SMTP | Password-reset and email-verification links are mailed only when a real mailer is configured (not `log`/`array`); otherwise the reset link is written to the server log only and never shown in the response (local env excepted). |
| `CACHE_STORE` | `file` (Docker default) | Login throttling (5/min per email+IP) lives in the cache; `array` would forget between requests. Use `database` or `redis` for multi-instance throttling. |
| `CACHE_STORE` | `array` (Docker default) | Plans, the module catalog and landing demo tenants use `Cache::remember`. `array` is per-request only (safe on serverless); use `file` on one persistent server or `database`/`redis` for a shared cross-request cache |

If `APP_KEY` is missing, the container falls back to a per-container
key file (`storage/app.key`) and logs a warning — that only keeps one
container consistent; Vercel filesystems are ephemeral and
per-instance, so it does **not** fix 419s across instances/redeploys.
A malformed `APP_KEY` fails the boot with a clear log error instead of
mysterious 419/500s. Stale forms (page open across a redeploy) are
redirected to a fresh form with a "session expired" message instead
of the raw 419 page.

Uploads (product images, business logo) are stored on the public
disk (`storage/app/public`, served via the `public/storage` symlink
the image creates). That disk is still ephemeral on Vercel, so
uploaded files can vanish on cold start; permanent uploads need an
S3-compatible disk. Existing tests that seed the demo need
`SEED_DEMO=true` in the test environment too.

## How tenancy works

1. Register → tenant + owner user created in one transaction, slug = your URL.
2. `EnsureTenantAccess` middleware resolves `/{slug}/...`, checks the user
   belongs to that tenant (super admin can open any), blocks suspended tenants,
   and forces the setup wizard on first visit.
3. Every tenant-owned table carries `tenant_id`; controllers always query
   through the tenant relation, so businesses can never see each other's data.

## Modules checklist (65)

### Phase 1 — Platform ✅ live
- [x] 1 Landing page · [x] 2 Login/Signup · [x] 3 Multi-tenant workspace
- [x] 4 Setup wizard (sample data per business type) · [x] 5 Staff & roles
- [x] 6 Subscription plans · [x] 7 Super admin · [x] 8 Settings

### Phase 2 — Menu & POS ✅ live
- [x] 9 Categories · [x] 10 Products/Menu (photo, veg mark, tax, stock) · [x] 11 Variants
- [x] 12 Add-ons · [x] 13 Combos · [x] 14 Recipes & margin costing
- [x] 15 AI Menu Import — photo/PDF/text → review grid → import
      (free AI providers below, smart text parser fallback,
      sample menu button so demo works without a key)
- [x] 16 QR Menu — public `/{slug}/menu` page + printable QR
- [x] 17 Billing Counter (search, category, cart, add-ons, hold bill)
- [x] 18 Tables · [x] 19 KOT print slip · [x] 20 Kitchen Display board
- [x] 21 Takeaway · [x] 22 Delivery · [x] 23 Split Bill · [x] 24 Coupons
- [x] 25 Payments (partial payment, method-wise today summary) · [x] 26 Day Close (expected vs actual cash)

### Phase 3 — Invoice & CRM ✅
- [x] 27 Invoices (from POS order one-click + manual with item rows)
- [x] 28 Invoice Designer (modern/classic/thermal, color, logo, footer, GST toggle, live preview)
- [x] 29 GST Invoice print/PDF (CGST/SGST breakup) · [x] 30 Thermal 80mm receipt
- [x] 31 Credit Notes / Refunds · [x] 32 Due Payments / Udhar (WhatsApp reminder)
- [x] 33 Customers CRUD · [x] 34 Customer History (orders, invoices, payments, points)
- [x] 35 Loyalty Points (earn/redeem rules) · [x] 36 Feedback (public `/{slug}/feedback` + QR)
- [x] 37 WhatsApp templates + wa.me links · [x] 38 Offer Campaigns (coupon broadcast)
- [x] 39 Birthday Reminders · [x] 40 Customer Groups & Tags

### Phase 4 — Inventory & Staff ✅
- [x] 41 Stock (adjust + movement log) · [x] 42 Low Stock Alerts · [x] 43 Suppliers CRUD
- [x] 44 Purchase Orders · [x] 45 Goods Received (stock auto-update) · [x] 46 Wastage
- [x] 47 Stock Transfer · [x] 48 Barcode labels (Code128, printable)
- [x] 49 Staff List (salary/shift) · [x] 50 Attendance · [x] 51 Shifts
- [x] 52 Payroll (attendance − advance + bonus) · [x] 53 Salary Advance · [x] 54 Performance

### Phase 5 — Reports & Extra ✅ 65/65 COMPLETE 🎉
- [x] 55 Sales Report (date range, daily chart, type/payment split)
- [x] 56 Product Report (top 5, slow movers, never sold, est. profit)
- [x] 57 GST Report (CGST/SGST split, rate-wise breakup)
- [x] 58 Profit/Loss (revenue − COGS − payroll − wastage − refunds, margin %)
- [x] 59 Staff Report (orders, sales, avg bill, present days)
- [x] 60 Export (CSV for Excel/Sheets + print-ready PDF summary)
- [x] 61 Analytics (30-day trend, category/payment/type/peak-hour charts, growth %)
- [x] 62 Notifications (auto-generated: low stock, dues, birthdays, feedback)
- [x] 63 Activity Log (search + action filter) · [x] 64 Backup (full JSON + CSV)
- [x] 65 Public Storefront `/{slug}/store` (cart → WhatsApp order, share QR)

## AI Menu Import — free API keys

Photo/PDF menu reading uses the first free provider key found in env
vars (never hardcoded). If one provider fails, the next is tried, then
the smart text parser. Add the key in `.env` locally, or in
**Vercel → Project → Settings → Environment Variables**, then redeploy.

| Priority | Provider | Model (default) | Reads | Free key |
|---|---|---|---|---|
| 1 | Google Gemini | `gemini-2.5-flash` | Photo + PDF | https://aistudio.google.com/apikey |
| 2 | Groq | `meta-llama/llama-4-scout-17b-16e-instruct` | Photo | https://console.groq.com/keys |
| 3 | OpenRouter | `qwen/qwen2.5-vl-72b-instruct:free` | Photo | https://openrouter.ai/keys |

```env
GEMINI_API_KEY=your-free-key
# GEMINI_MODEL=gemini-2.5-flash
GROQ_API_KEY=your-free-key
# GROQ_MODEL=meta-llama/llama-4-scout-17b-16e-instruct
OPENROUTER_API_KEY=your-free-key
# OPENROUTER_MODEL=qwen/qwen2.5-vl-72b-instruct:free
```

Steps: open a link above → create a free API key → paste it in env →
redeploy/restart → open **AI Menu Import**; the page shows which
provider is connected. Free-tier limits change over time, so check the
provider page. Best free pick: **Gemini** (only one that also reads
PDF menus); Groq is the fastest photo backup.

## Interview talking points

- Tenant isolation design and why single-DB first, stancl/tenancy later
- Slug routing + middleware chain (auth → tenant → role)
- Plan limits enforced in controllers (users, products)
- Idempotent seeder so the demo resets cleanly on every cold start
- Feature tests: tenant isolation, role blocking, admin suspend, plan upgrade
- POS totals/coupon/tax always recalculated on server, never trusted from JS
- AI import has a review grid: nothing saves until owner confirms
- Every stock change writes a movement row: purchase, wastage, transfer, adjust
- Payroll is derived, not typed: salary × present days − advances + bonus
- Notifications are generated from live conditions, only read-state is stored
- Reports group in PHP collections so sqlite (demo) and mysql behave the same
- Storefront needs no payment gateway: cart deep-links into WhatsApp
