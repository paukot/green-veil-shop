# Green Veil

Full-stack cosmetics e-commerce platform built with Laravel, Inertia/Vue, and FilamentPHP. Covers catalog browsing and filtering, guest and authenticated shopping bags, promo codes, webhook-driven Stripe Checkout, order tracking, and a full administrative panel.

**Live Demo:** [greenveil.paulinakot.dev](https://greenveil.paulinakot.dev/)

![Tests](https://github.com/paukot/green-veil-shop/actions/workflows/tests.yml/badge.svg)

---

## Tech Stack

- **Backend:** PHP [8.5], Laravel [13.x]
- **Frontend:** Vue 3, Inertia.js, [Tailwind CSS / SCSS]
- **Admin Panel:** FilamentPHP [5.x]
- **Database:** [MySQL / PostgreSQL]
- **Payments:** Stripe Checkout & Webhooks
- **Testing:** Pest

---

## Key Features

**Storefront & Customer Flows**

- Multi-category product catalog (skincare, makeup, hair, body, and fragrances) with filtering and pagination
- Guest and authenticated shopping bags with saved favourites and order history
- Promo code validation and discount calculation at checkout
- Order confirmation and status tracking

**Payments & Fulfillment**

- Hosted Stripe Checkout integration
- Webhook-driven payment confirmation and order state updates so fulfillment does not rely solely on browser redirects

**Administration (FilamentPHP)**

- Product, category, and inventory management
- Promo code configuration
- Order management and status workflows

---

## Engineering Highlights

- **Webhook-first payment flow:** Order completion is driven by verified Stripe webhook events rather than client-side success callbacks, preventing lost or inconsistent orders when users close the tab mid-redirect.
- **Automated test coverage:** Pest feature tests cover critical checkout flows, webhook/order handling, and FilamentPHP admin workflows.
- **Clean full-stack boundary:** Inertia.js bridges Laravel controllers and Vue components without maintaining a separate REST API layer for storefront views, while FilamentPHP isolates back-office tooling.

---

## Demo Access

- **Storefront:** [greenveil.paulinakot.dev](https://greenveil.paulinakot.dev/)
- **Admin Panel:** `https://greenveil.paulinakot.dev/admin`

---

## Local Setup

### Prerequisites

- PHP [8.5] & Composer
- Node.js [20+] & npm
- [MySQL / PostgreSQL]
- [Stripe CLI](https://stripe.com/docs/stripe-cli) (for testing webhooks locally)

### Installation

```bash
git clone [https://github.com/paukot/green-veil-shop.git](https://github.com/paukot/green-veil-shop.git)
cd green-veil-shop

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure your database and Stripe credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_DATABASE=green_veil
DB_USERNAME=root
DB_PASSWORD=

STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

Run migrations and seeders, then start the development servers:

```bash
php artisan migrate --seed
npm run dev
php artisan serve
```

### Testing Stripe Webhooks Locally

Forward Stripe events to your local webhook endpoint in a separate terminal:

```bash
stripe listen --forward-to [http://127.0.0.1:8000/stripe/webhook](http://127.0.0.1:8000/stripe/webhook)
```

Copy the signing secret (`whsec_...`) printed by the CLI into `STRIPE_WEBHOOK_SECRET` in `.env`.

---

## Running Tests

```bash
php artisan test
```

---

## Screenshots

<!-- Drop 2 clean screenshots in docs/screenshots/ so reviewers can preview the app immediately -->

| Storefront                                     | Admin Panel (FilamentPHP)                  |
| ---------------------------------------------- | ------------------------------------------ |
| ![Storefront](docs/screenshots/storefront.png) | ![Admin Panel](docs/screenshots/admin.png) |
