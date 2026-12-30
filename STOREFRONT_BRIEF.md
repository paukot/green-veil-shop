# STOREFRONT_BRIEF.md — Green Veil

## Brand & Storefront Voice

- Brand: Green Veil (botanical cosmetics & evening skincare)
- Copy tone: Calm, tactile, concise. Short editorial headlines and plain, readable product/checkout labels. Avoid cheesy AI marketing clichés ("unlock your radiance", "elevate your ritual", "curated luxury journey").

## Technical Scope & Preservation Rules

- Stack: Laravel + Inertia.js + Vue storefront (keep existing FilamentPHP admin panel untouched).
- Preserve all existing backend functionality without regressions:
    - Catalog filtering, search, and sorting
    - Guest and authenticated shopping carts
    - Promo code application and removal
    - Stripe Checkout handoff & webhook-driven order confirmation
    - Order tracking and account order history
- Preserve all existing `data-testid` attributes, ARIA labels, accessible link/button text conventions where E2E tests rely on them, and form input `name` bindings.

## Storefront Views to Redesign

### 1. Header & Navigation

- Clean sticky frosted header (`rgba(245, 250, 246, 0.85)` + `backdrop-filter: blur(12px)` + `1px` bottom border).
- Left: `Green Veil` wordmark in `Domine`.
- Center/Right: Shop/Catalog, Track Order, Account/Sign In, and Bag trigger showing live item count in a soft deep-rose or sage badge.

### 2. Homepage

- Hero: Calm editorial hero with a `Domine` H1 with deep-rose upright emphasis (e.g., `Quiet care that rests like a <em>veil.</em>`), 1–2 line plain description, and one primary deep-rose button (`Shop Collection`). Keep it airy—no busy carousels or noisy promo popups.
- Featured Collection: 3–4 real products from the existing database in a clean `3:4` grid with hover reveal and direct navigation/add-to-bag.
- Minimal Brand Note: 3 quiet, border-separated editorial columns (no generic icon boxes)—short factual notes on formulation, care, and shipping—leading cleanly into the footer.

### 3. Catalog & Filtering

- Clean page header + horizontal category links and sleek elevated dropdowns/controls for sorting or price/attribute filters (matching existing Inertia query parameters).
- Responsive product grid: 3 columns on desktop, 2 on tablet, 1–2 on mobile.
- Product card anatomy: edge-to-edge `3:4` photo, `Domine` or clean `Roboto` product name, crisp `tabular-nums` price, and subtle primary/secondary Add to Bag action.
- Clean empty state if filters return zero products (with a single `Reset Filters` button).

### 4. Product Detail Page (PDP)

- Two-column desktop split (sticky `3:4` product image stage on the left, calm purchase column on the right).
- Right column: breadcrumb, `Domine` title, `tabular-nums` price + soft sage stock indicator, concise description, quantity selector + full-width deep-rose `Add to Bag` button, and clean `1px`-bordered expandable sections for any existing product metadata (ingredients, usage, shipping).

### 5. Cart (Drawer and/or Cart Page) & Promo Codes

- Satin-bordered line items with miniature staged thumbnails, accessible quantity stepper (`-` / `+`), remove button, and `tabular-nums` line totals.
- Promo code section: clean elevated input + `Apply` button; when active, render the applied code as a soft sage badge (`✓ CODE — -$X.XX`) with a clear remove button.
- Clear breakdown (Subtotal, Discount if applied, Shipping/Total) and a decisive deep-rose `Proceed to Checkout` CTA.
- Friendly empty-cart state with a single link back to the catalog.

### 6. Pre-Stripe Checkout, Order Confirmation & Order Tracking

- Forms use `--bg-elevated` inputs with `8px` radius, clear focus rings (`--accent-sage`), and readable `--accent-error` validation messages.
- Order Tracking / Receipt view: treat it like a luxury apothecary receipt—order number in `tabular-nums`, clean status progress bar/steps (`--accent-sage` for completed steps), shipping details, and itemized line totals in `tabular-nums`.

### 7. Auth & Account Pages

- Login / Register: centered satin card (`max-width: 440px`) on the light canvas with clean inputs and zero visual clutter.
- Account / Order History: clean bordered table/ledger of past orders with soft status badges and direct links to each order's detail/tracking view.

### 8. Footer

- Compact 2-row footer separated by `1px solid var(--border-soft)`: `Green Veil` wordmark + short nav links (Catalog, Track Order, Account) on top, quiet copyright line below.
