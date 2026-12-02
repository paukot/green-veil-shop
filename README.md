# Green Veil

A cosmetics shop that works like a real one. Shoppers can browse and filter the catalogue, pick a shade, pay through Stripe Checkout, get an invoice PDF and review what they bought. Staff run the shop from a Filament admin panel with roles, refunds, review moderation and live metrics.

[![CI/CD](https://github.com/paukot/green-veil-shop/actions/workflows/ci-cd.yml/badge.svg?branch=master)](https://github.com/paukot/green-veil-shop/actions/workflows/ci-cd.yml)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHPStan level 8](https://img.shields.io/badge/PHPStan-level%208-2a5ea7)
![Type coverage 100%](https://img.shields.io/badge/type%20coverage-100%25-brightgreen)
![License: MIT](https://img.shields.io/badge/license-MIT-blue)

**Live demo:** [greenveil.paulinakot.dev](https://greenveil.paulinakot.dev/)

| Storefront                                         | Product page                                   |
| -------------------------------------------------- | ---------------------------------------------- |
| ![Storefront home page](docs/screenshots/home.png) | ![Product page](docs/screenshots/product.png)  |
| **Checkout**                                       | **Admin panel (Filament)**                     |
| ![Checkout](docs/screenshots/checkout.png)         | ![Admin dashboard](docs/screenshots/admin.png) |

## Try it

| What                           | Where                                                                    | Sign in                                         |
| ------------------------------ | ------------------------------------------------------------------------ | ----------------------------------------------- |
| Storefront                     | [greenveil.paulinakot.dev](https://greenveil.paulinakot.dev/)            | `customer@example.com` / `password`             |
| Admin panel (read-mostly demo) | [greenveil.paulinakot.dev/admin](https://greenveil.paulinakot.dev/admin) | `demo@example.com` / `demo-admin`               |
| Stripe Checkout (test mode)    | Any order paid by card                                                   | `4242 4242 4242 4242`, any future date, any CVC |

- You don't need an account to check out. Place an order as a guest, then register in the same browser and the order moves into your new account.
- The demo admin can see every area and move orders through fulfilment. It can't change the catalogue, settings, staff accounts or its own sign-in details.
- **Everything resets every night at 03:30 UTC** to the seed data, so feel free to click every button.

## What's inside

**Storefront** (Inertia v3, Vue 3, TypeScript, Tailwind 4, server-side rendered)

- Catalogue with faceted filters for skin type, hair type, ingredients, claims, brand and price. Live search, sorting and a "top rated" view.
- Product variants (shades and sizes), each with its own price, SKU and stock.
- Bag and wishlist for guests and signed-in shoppers. Both are kept in local storage and synced to the server.
- Promo codes, free-shipping threshold, VAT shown at checkout by country.
- Checkout with Stripe or offline payment (bank transfer, cash on delivery).
- Account area: orders with a status timeline, invoice and credit-note PDFs, addresses, in-app notifications, reviews for products you bought.
- SEO: canonical URLs, Open Graph, JSON-LD (`Product`, `AggregateRating`, `BreadcrumbList`), sitemap.

**Admin panel** (Filament 5)

- Products, variants, taxonomy, brands, promotions, home-page slider, delivery and payment options, countries with VAT rates.
- Orders: fulfilment actions, refunds (full or partial, each with its own credit note) and the full history of status changes.
- Review moderation queue, low-stock alerts, database notifications for new orders and payment problems.
- Staff accounts with role-based permissions, and [Laravel Pulse](https://pulse.laravel.com) for staff with System access.

## How an order moves through the system

```mermaid
flowchart LR
    A[Checkout form] --> B[CheckoutRequest]
    B --> C[PlaceOrder action<br/>locks variants, reserves stock]
    C --> D{PaymentGateway}
    D -->|card| E[Stripe Checkout]
    D -->|offline| F[Awaiting payment]
    E --> G[Stripe webhook]
    G --> H[(stripe_events inbox)]
    H --> I[HandleStripeWebhook job<br/>queued, idempotent]
    I --> J[MarkOrderPaid]
    F -->|staff confirms| J
    J --> K[TransitionOrder<br/>row lock + history row]
    K --> L[Domain events]
    L --> M[In-app notifications]
    L --> N[Admin alerts]
    J --> O[Invoice PDF]
```

The success page doesn't decide whether an order was paid. Stripe's webhook decides that. Each event is saved to an inbox table before any work happens, then a queued job handles it under a row lock. A duplicate or retried event changes nothing. If the shopper comes back from Stripe before the webhook arrives, the success page asks Stripe for the session status itself (`ReconcileStripeCheckoutSession`).

## Why it's built the way it is

- **Money is integer cents.** [`App\Support\Money`](app/Support/Money.php) is an immutable value object: addition, percentages, and splitting a discount across lines without losing a cent. Rounding is half away from zero and documented in one place. The database stores `*_cents` columns, never floats.
- **VAT-inclusive prices, as in EU retail.** [`TaxCalculator`](app/Services/Tax/TaxCalculator.php) takes the VAT out of each line after the discount is split, at the rate of the delivery country. The per-line amounts add up exactly to the order total. The storefront repeats the same calculation in TypeScript, and both sides are tested against the same cases.
- **Variants are what you buy.** Stock is reserved on the variant. All of an order's variants are locked in one ordered `lockForUpdate` query, so two checkouts can't deadlock or both take the last item. A separate CI job runs these tests on MySQL 8.4, because SQLite ignores row locks.
- **Orders follow a small state machine.** [`OrderStatus::allowedTransitions()`](app/Enums/OrderStatus.php) lists the legal moves. Every status change goes through [`TransitionOrder`](app/Actions/Orders/TransitionOrder.php), which locks the row, checks the move, records who made it and why, then dispatches a domain event. Apart from creating the order, nothing else writes the status column.
- **Guest orders are claimed by session, not by email.** Matching on email would let anyone who registers with your address see your orders. A guest order joins an account only when the shopper registers or signs in during the same session that placed it ([`GuestOrderSession`](app/Services/GuestOrderSession.php)).
- **No mail server, by choice.** Order updates arrive as database notifications (a bell in the header, plus Filament's notifications for staff). Invoices and credit notes are PDFs rendered on demand. Their numbers come from a per-year counter with no gaps ([`DocumentNumbers`](app/Services/DocumentNumbers.php)), as accounting requires.
- **A responsive bag that stays correct.** The bag and wishlist update in local storage instantly and sync to the server after a short pause. A response is applied only when nothing changed while it was in flight, so a slow request never overwrites a newer click. Vitest covers that race ([`debouncedSync.test.ts`](resources/js/lib/debouncedSync.test.ts)).
- **Payment providers are pluggable.** Stripe and offline payment both implement [`PaymentGateway`](app/Payments/Contracts/PaymentGateway.php). The checkout and refund code don't know which provider they're talking to.
- **A demo that's safe to share.** The public admin account has a read-mostly role. The nightly reset empties the tables and seeds them again rather than running `migrate:fresh`, which production blocks.

## Quality gates

Every push runs these checks in parallel. Master deploys only when all of them pass, and it deploys the exact Docker image that was tested ([`.github/workflows/ci-cd.yml`](.github/workflows/ci-cd.yml)).

| Check                   | What it covers                                                                                                    |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Pest (SQLite, parallel) | About 640 feature, unit and architecture tests, including permission and order-transition matrices                |
| Pest on MySQL 8.4       | Checkout, order and payment tests (stock locking included) against a real database                                |
| Pest browser (Chromium) | Guest checkout, then registration and the order showing up in the new account; storefront pages without JS errors |
| Vitest                  | Bag and wishlist sync, money formatting and VAT parity with the server                                            |
| PHPStan level 8         | No baseline, plus 100% type coverage                                                                              |
| Pint, Oxlint, `vue-tsc` | Code style, lint and strict TypeScript (`noUncheckedIndexedAccess`)                                               |
| Docker                  | Production image build plus a boot smoke test, pushed to GHCR tagged by commit                                    |

## Running it locally

You need PHP 8.5, Composer, Node 26 and npm. Tests use SQLite and need nothing else.

```bash
git clone https://github.com/paukot/green-veil-shop.git
cd green-veil-shop
composer setup              # install, .env, app key, migrate, build assets
php artisan db:seed         # demo catalogue, orders, reviews and accounts
composer dev                # app server, queue, logs and Vite together
```

Seeding downloads a small set of product photos (`php artisan app:fetch-seed-images`). Offline it still finishes, and the shop shows placeholder images instead. Locally the admin panel at `/admin` accepts `admin@example.com` / `password`.

To pay with Stripe locally, add test keys to `.env` (`STRIPE_KEY`, `STRIPE_SECRET`) and forward webhooks:

```bash
stripe listen --forward-to http://127.0.0.1:8000/stripe/webhook
```

Then copy the printed `whsec_…` secret into `STRIPE_WEBHOOK_SECRET`. Bank transfer and cash on delivery work without any keys.

### Tests

```bash
composer test               # Pint, PHPStan, type coverage, then Pest in parallel
composer test:pest          # just Pest
npm test                    # Vitest
npm run check               # format, lint and type-aware lint
npm run build && composer test:browser   # browser tests (needs Playwright's Chromium)
```

## Deployment

Production runs on a single server with Docker Compose. The stack is FrankenPHP (classic mode) for the app, a queue worker, the scheduler, the Inertia SSR server, MySQL 8.4 and Redis, all behind Caddy and Cloudflare. CI builds the image once, pushes it to GHCR, and the server pulls the exact tested build. See [DEPLOY.md](DEPLOY.md) for first-time setup, secrets, backups and rollback.

I chose classic mode over Octane's worker mode on purpose. A shop this size gains little from it, and classic mode rules out a whole class of state-leak bugs between requests.

## What I'd do next

- **Multiple currencies.** `Money` already carries a currency. Prices per market and Stripe's currency-specific minimums are what's left.
- **Real search.** MySQL full-text search is enough for a few hundred products. Meilisearch through Laravel Scout would add typo tolerance and better ranking.
- **Email** for order confirmations, sent from the same domain events that drive the in-app notifications today.
- **Inventory history**: an append-only stock ledger instead of a counter, so every change to stock is explained.

## License

[MIT](LICENSE)
