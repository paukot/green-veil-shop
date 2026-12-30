# DESIGN.md — Green Veil (Nocturnal Veil)

## Register & Atmosphere

Luxury evening skincare & botanical apothecary (Byredo meets quiet modern DTC). A near-white green canvas, white cards, dark evergreen ink, deep rose accents, and sage status indicators. Romantic, calm, and tactile—never neon, harsh black, or loud promo-slop.

## Color Roles

- --bg-ground: #F5FAF6 (very light green canvas, almost white)
- --bg-surface: #FFFFFF (product cards, cart drawer, auth/tracking panels)
- --bg-elevated: #E7F0E9 (inputs, active filters, order summary boxes, hover fill)
- --bg-photo-mat-light: #EFEAE1 (warm linen — shows beside product-page photos that are not square)
- --bg-photo-mat-dark: #141D19 (unused)
- --ink-primary: #16211B (dark evergreen headings, prices, primary copy)
- --ink-secondary: #4C5D53 (descriptions, secondary metadata, labels — AA compliant)
- --ink-muted: #7C8D82 (decoration only, never text)
- --border-soft: rgba(22, 33, 27, 0.12) (1px edge)
- --border-hover: rgba(138, 75, 58, 0.40) (rose hover edge)
- --accent-rose: #8A4B3A (deep rose — serif emphasis, primary "Add to Bag" / "Checkout" CTA fill with white ink, active underline)
- --accent-sage: #2F6440 (botanical green — applied promo code badge, Paid/Delivered order status, focus rings)
- --accent-sage-tint: rgba(47, 100, 64, 0.10) (soft botanical badge background)
- --accent-error: #A3303A (dusty red for form validation & out-of-stock states)

## Typography

- Display: "Domine" (weight 400, no italics: the family has none, tracking -0.02em, line-height 1.08; use upright <em> tinted --accent-rose on 1-2 key words per editorial headline)
- UI & Body: "Roboto" (15px/1.6, clean navigation, buttons, product copy, form labels)
- Prices & Commerce Metadata: "Roboto", same as UI (font-variant-numeric: tabular-nums on ALL prices, subtotals, discounts, volumes, promo codes, and order numbers)

## Product Image Framing (Adaptive Rule)

- Inspect existing product imagery in `public/` or `storage/` before styling cards.
- Product cards: the photo runs edge to edge across the top of the card (`aspect-ratio: 3 / 4`, `object-fit: cover`), with no frame or mat. The card clips its corners.
- Product page: the photo area sits flush in the panel and the photo is contained, never cropped.
- Overlays (badge, heart, zoom) sit the same distance from the top and side edges.

## Surface Craft & Geometry

- Max container width: 1200px; outer padding: 20px mobile / 48px desktop
- Border radius: 8px on buttons, inputs, cards, panels, menus and photos; 4px on badges and count bubbles. A shape nested with a gap under 8px uses 8px minus the gap. Only radios, spinners and progress bars are round.
- Satin finish: 1px solid var(--border-soft)
- Atmosphere: one subtle radial glow at the top of the storefront (6% champagne rose left, 5% forest sage right) — never behind individual cards or buttons

## Motion Rules

- Silky, restrained transitions: 240ms cubic-bezier(0.22, 1, 0.36, 1)
- Product cards lift gently (`translateY(-2px)`) with a subtle `1.03x` image scale inside `overflow: hidden`
- Cart drawer and filter updates transition smoothly in 220ms
- Zero scroll-triggered fade-ins on product grids; full `prefers-reduced-motion` compliance

## Hard Bans (Build-Breaking Rules)

- No pure `#000000`, neon lime/emerald glows, or loud sale-banner red
- No fake e-commerce dark patterns (countdown timers, "X people viewing this", fake scarcity popups, spinning discount wheels)
- No cramped 5-column grids or cluttered mega-footers
- No eyebrow labels above titles, and no decorative status dots
- Do NOT remove or rename existing `data-testid` attributes, accessible button/input names, Inertia routes, or backend form field names
- Do NOT redesign or break the FilamentPHP `/admin` panel structure
