/**
 * An amount as the server sends it (App\\Support\\Money): integer cents, the currency, and the
 * server-formatted string to display. Never do arithmetic on `formatted`.
 */
export type Money = {
    cents: number;
    currency: string;
    formatted: string;
};

export type CategoryNavigationItem = {
    id: number;
    slug: string;
    name: string;
    /** Only departments (top level) carry an image, for the mega menu feature tile. */
    image?: string | null;
    image_srcset?: string | null;
    children?: CategoryNavigationItem[];
};

/** The shared `cart` prop: enough for the header badge and the mini bag. */
export type CartSummary = {
    count: number;
    subtotal: Money;
    free_shipping_threshold: Money | null;
};

export type FlashMessages = {
    success?: string | null;
    info?: string | null;
    error?: string | null;
};

export type CustomerUser = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at?: string | null;
    created_at?: string;
};

export type DemoInfo = {
    notice: string;
    /** Stripe's published test card. */
    test_card: { number: string; expiry: string; cvc: string };
    /** e.g. "Resets nightly at 03:30 UTC". */
    resets: string;
};

export type SharedProps = {
    name: string;
    /** Absolute site URL without a trailing slash, for canonical and Open Graph links. */
    app_url: string;
    shop: {
        currency: string;
        locale: string;
    };
    /** Null unless the shop runs as the public portfolio demo. */
    demo: DemoInfo | null;
    navigation: CategoryNavigationItem[];
    auth: {
        user: CustomerUser | null;
    };
    cart: CartSummary;
    favourites: number[];
    /** Null for guests. */
    notifications: { unread_count: number } | null;
    flash: FlashMessages;
};

export type HeroSlide = {
    id: number;
    image: string;
    image_srcset?: string | null;
    url?: string | null;
    url_opens_in_new_tab: boolean;
    title?: string | null;
    subtitle?: string | null;
    alt_text?: string | null;
    button_label?: string | null;
};

export type PromotionBanner = {
    id: number;
    name: string;
    description?: string | null;
    code?: string | null;
    discount_type: 'percentage' | 'fixed_amount';
    /** Hundredths: basis points for a percentage (1500 = 15 %), cents for a fixed amount. */
    discount_value: number;
    minimum_order?: Money | null;
};

export type ProductCardData = {
    id: number;
    slug: string;
    name: string;
    short_description?: string | null;
    /** The cheapest active variant's price; "from" when `has_price_range`. */
    price: Money | null;
    compare_at_price?: Money | null;
    discount_percentage?: number | null;
    has_price_range: boolean;
    main_image: string;
    main_image_srcset?: string | null;
    category?: {
        id: number;
        slug: string;
        name: string;
    } | null;
    is_in_stock: boolean;
    /** Average of published reviews; null until the first one is published. */
    rating_avg: number | null;
    rating_count: number;
    brand?: {
        id: number;
        name: string;
        slug: string;
    } | null;
    volume?: number | null;
    unit?: string;
    formatted_unit_price?: string | null;
    variants_count: number;
    /** Set when the product has a single variant, so a card can add it straight to the bag. */
    quick_add_variant: ProductVariantItem | null;
};

export type CategoryCardData = {
    id: number;
    slug: string;
    name: string;
    description?: string | null;
    image?: string | null;
    image_srcset?: string | null;
};

export type HomePageProps = {
    heroSlides: HeroSlide[];
    promotions: PromotionBanner[];
    featuredCategories: CategoryCardData[];
    featuredProducts?: ProductCardData[] | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type PaginatedData<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        path: string;
        per_page: number;
        to: number | null;
        total: number;
    };
};

export type BreadcrumbItem = {
    name: string;
    url: string;
};

export type ProductVariantItem = {
    id: number;
    name: string;
    variant_type: string;
    color_hex?: string | null;
    sku: string;
    barcode?: string | null;
    price: Money;
    compare_at_price?: Money | null;
    discount_percentage?: number | null;
    track_inventory: boolean;
    /** Units that can be sold, or null when stock is not tracked. */
    available_quantity: number | null;
    is_in_stock: boolean;
    is_default: boolean;
    image?: string | null;
    formatted_unit_price?: string | null;
};

export type CosmeticLookupItem = {
    id: number;
    name: string;
    slug: string;
    inci_name?: string | null;
    description?: string | null;
};

export type FacetOption = {
    id?: number;
    value?: string;
    name?: string;
    slug?: string;
    products_count?: number;
    count?: number;
};

export type FilterFacets = {
    brands: FacetOption[];
    skin_types: FacetOption[];
    hair_types: FacetOption[];
    effects: FacetOption[];
    ingredients: FacetOption[];
    claims: FacetOption[];
    classifications: FacetOption[];
    formula_types: FacetOption[];
    genders: FacetOption[];
    spf: FacetOption[];
    origins: FacetOption[];
};

export type CatalogFilters = {
    q?: string;
    category?: string;
    brands?: string;
    skin_types?: string;
    hair_types?: string;
    effects?: string;
    ingredients?: string;
    claims?: string;
    classifications?: string;
    formula_types?: string;
    genders?: string;
    spf?: string;
    manufactured_in?: string;
    min_price?: number | string | null;
    max_price?: number | string | null;
    in_stock?: boolean;
    /** Lowest average rating to show, e.g. 4 for "4 stars & up". */
    min_rating?: number | null;
    sort?: string;
};

export type CategoryFilterItem = {
    id: number;
    slug: string;
    name: string;
    products_count: number;
};

export type CategoryPageProps = {
    category: {
        id: number;
        slug: string;
        name: string;
        description?: string | null;
        image?: string | null;
        parent?: {
            id: number;
            slug: string;
            name: string;
        } | null;
        children: Array<{
            id: number;
            slug: string;
            name: string;
            image?: string | null;
        }>;
    };
    products: PaginatedData<ProductCardData>;
    breadcrumbs: BreadcrumbItem[];
    filters: CatalogFilters;
    /** Deferred: loads after the first paint. */
    facets?: FilterFacets;
};

export type CatalogIndexProps = {
    products: PaginatedData<ProductCardData>;
    filters: CatalogFilters;
    /** Deferred, with `facets`: loads after the first paint. */
    categories?: CategoryFilterItem[];
    facets?: FilterFacets;
};

export type ProductImageDetail = {
    id: number;
    path: string;
    srcset?: string | null;
    alt_text?: string | null;
    is_primary: boolean;
};

export type ProductDetail = {
    id: number;
    slug: string;
    name: string;
    short_description?: string | null;
    description?: string | null;
    /** "From" price; the page shows the selected variant's price. */
    price: Money | null;
    compare_at_price?: Money | null;
    discount_percentage?: number | null;
    has_price_range: boolean;
    rating_avg: number | null;
    rating_count: number;
    is_in_stock: boolean;
    default_variant_id: number | null;
    main_image?: string | null;
    main_image_srcset?: string | null;
    images: ProductImageDetail[];
    category?: {
        id: number;
        slug: string;
        name: string;
    } | null;
    promotions: PromotionBanner[];

    // Brand & Series
    brand?: {
        id: number;
        name: string;
        slug: string;
        logo_path?: string | null;
    } | null;
    series?: string | null;

    // Volume & EU Unit Pricing
    volume?: number | null;
    unit?: string;
    unit_price_base_amount?: number;
    formatted_unit_price?: string | null;

    // Cosmetic Classification & Demographics
    classification?: string | null;
    gender?: string;
    age_range?: string | null;
    formula_type?: string | null;
    spf?: string | null;

    // Origin & Regulatory
    manufactured_in?: string | null;
    manufactured_in_name?: string | null;
    pao_months?: number | null;
    responsible_person?: string | null;

    // Editorial & Regulatory Content
    inci_list?: string | null;
    how_to_use?: string | null;
    warnings?: string | null;
    custom_characteristics?: Record<string, string> | null;

    // Variants & Lookups
    variants?: ProductVariantItem[];
    skin_types?: CosmeticLookupItem[];
    hair_types?: CosmeticLookupItem[];
    effects?: CosmeticLookupItem[];
    ingredients?: CosmeticLookupItem[];
    claims?: CosmeticLookupItem[];
};

/** A published review (App\\Http\\Resources\\ReviewResource). */
export type ReviewItem = {
    id: number;
    rating: number;
    title: string | null;
    body: string;
    /** First name and initial, e.g. "Sophie N." */
    author: string;
    verified_purchase: boolean;
    variant_name?: string | null;
    created_at: string | null;
};

export type ReviewSummary = {
    average: number | null;
    count: number;
    /** Published reviews per star count, keyed 5 down to 1. */
    histogram: Record<number, number>;
};

/** What the visitor can do: sign in, nothing (not bought), write one, or see theirs. */
export type ReviewState = {
    state: 'guest' | 'not_purchased' | 'eligible' | 'reviewed';
    review: { rating: number; status: string; status_label: string } | null;
};

export type ProductDetailPageProps = {
    product: ProductDetail;
    relatedProducts?: ProductCardData[] | null;
    breadcrumbs: BreadcrumbItem[];
    /** An Inertia scroll prop: "Show more" appends the next page to `data`. */
    reviews: { data: ReviewItem[] };
    /** Deferred, with `reviewState`: loads after the first paint. */
    reviewSummary?: ReviewSummary;
    reviewState?: ReviewState;
};

/** One bag line, keyed by the variant bought (App\\Http\\Resources\\CartLineResource). */
export type CartItemData = {
    variant_id: number;
    product_id: number;
    quantity: number;
    name: string;
    variant_name: string;
    slug: string;
    sku: string;
    image?: string | null;
    price: Money;
    compare_at_price?: Money | null;
    discount_percentage?: number | null;
    line_total: Money;
    track_inventory: boolean;
    available_quantity: number | null;
    is_in_stock: boolean;
    formatted_unit_price?: string | null;
    brand?: { id: number; name: string; slug: string } | null;
    category?: { id: number; name: string; slug: string } | null;
};

export type DeliveryOptionItem = {
    id: number;
    code: string;
    name: string;
    price: Money;
    free_threshold?: Money | null;
    is_free: boolean;
    /** What this option costs for the current bag. */
    cost: Money;
    delivery_label?: string | null;
    description?: string | null;
};

export type CartSummaryData = {
    count: number;
    subtotal: Money;
    free_shipping_threshold: Money | null;
    amount_until_free_shipping: Money;
    qualifies_for_free_shipping: boolean;
    discount: Money;
    total: Money;
};

export type AppliedPromotionData = {
    id: number;
    name: string;
    description?: string | null;
    code?: string | null;
    discount_type: 'percentage' | 'fixed_amount';
    discount_value: number;
    minimum_order?: Money | null;
    discount: Money;
};

export type AvailablePromotionData = {
    id: number;
    name: string;
    description?: string | null;
    code?: string | null;
    discount_type: 'percentage' | 'fixed_amount';
    discount_value: number;
    minimum_order?: Money | null;
    applies_to_all_products: boolean;
    is_eligible: boolean;
    is_applied: boolean;
    amount_needed: Money;
};

export type CartPageProps = {
    items: CartItemData[];
    summary: CartSummaryData;
    deliveryOptions: DeliveryOptionItem[];
    appliedPromotion?: AppliedPromotionData | null;
    availablePromotions?: AvailablePromotionData[];
};

export type PaymentOptionItem = {
    id: number;
    code: string;
    driver: string;
    name: string;
    description?: string | null;
    instructions?: string | null;
};

export type CheckoutCustomer = {
    name: string;
    email: string;
} | null;

export type SavedAddressItem = {
    id: number;
    label: string;
    recipient_name: string;
    phone?: string | null;
    line1: string;
    line2?: string | null;
    city: string;
    postal_code: string;
    country: string;
    country_name?: string | null;
    formatted: string;
    is_default: boolean;
    created_at?: string | null;
};

export type CheckoutPageProps = {
    items: CartItemData[];
    summary: CartSummaryData;
    deliveryOptions: DeliveryOptionItem[];
    paymentOptions: PaymentOptionItem[];
    countries?: Array<{ value: string; label: string }>;
    customer: CheckoutCustomer;
    savedAddresses?: SavedAddressItem[];
    canSaveAddress?: boolean;
    appliedPromotion?: AppliedPromotionData | null;
    availablePromotions?: AvailablePromotionData[];
    /** VAT per shipping country: rate in basis points and the VAT inside the goods. */
    vat: {
        rates: Record<string, number>;
        goods_tax: Record<string, Money>;
    };
};

export type OrderDetailData = {
    public_id: string;
    number: string;
    status: string;
    payment_status: string;
    subtotal: Money;
    discount: Money;
    shipping: Money;
    tax: Money;
    tax_rate_bps: number;
    invoice_number?: string | null;
    total: Money;
    refunded: Money;
    currency: string;
    customer_name: string;
    customer_email: string;
    customer_phone?: string | null;
    shipping_address: {
        line1: string;
        line2?: string | null;
        city: string;
        postal_code: string;
        country: string;
    };
    billing_address?: {
        line1: string;
        line2?: string | null;
        city: string;
        postal_code: string;
        country: string;
    } | null;
    placed_at?: string | null;
    paid_at?: string | null;
    notes?: string | null;
    items?: OrderItemData[];
    deliveryOption?: {
        name: string;
        code: string;
        delivery_label?: string | null;
    } | null;
    paymentOption?: {
        name: string;
        code: string;
        driver: string;
        description?: string | null;
        instructions?: string | null;
    } | null;
};

export type OrderItemData = {
    id: number;
    product_id?: number | null;
    product_variant_id?: number | null;
    product_slug?: string | null;
    product_name: string;
    variant_name?: string | null;
    sku?: string | null;
    product_image?: string | null;
    unit_price: Money;
    quantity: number;
    line_total: Money;
};

export type CheckoutCancelPageProps = {
    order: {
        public_id: string;
        number: string;
        total: Money;
        currency: string;
    };
};

export type AccountOrderListItem = {
    public_id: string;
    number: string;
    status: string;
    payment_status: string;
    total: Money;
    currency: string;
    /** ISO timestamp. */
    placed_at: string | null;
    items_count: number;
    first_item_image?: string | null;
    delivery_name?: string | null;
    payment_driver?: string | null;
};

export type AccountOrdersPageProps = {
    orders: PaginatedData<AccountOrderListItem>;
};

/** One recorded change in an order's lifecycle, oldest first. */
export type OrderTimelineEntry = {
    id: number;
    headline: string;
    status: string;
    payment_status: string;
    occurred_at: string;
};

export type OrderRefundData = {
    id: number;
    credit_note_number: string | null;
    amount: Money;
    created_at: string | null;
};

export type AccountOrderDetailProps = {
    order: OrderDetailData;
    items: OrderItemData[];
    deliveryOption?: OrderDetailData['deliveryOption'];
    paymentOption?: OrderDetailData['paymentOption'];
    timeline: OrderTimelineEntry[];
    refunds: OrderRefundData[];
    /** Per product id: 'can_review', or the status of the customer's review. Empty until delivered. */
    reviewStates: Record<
        number,
        'can_review' | 'pending' | 'approved' | 'rejected'
    >;
};

export type CustomerNotification = {
    id: string;
    kind: string | null;
    title: string;
    body: string;
    order_number: string | null;
    read: boolean;
    created_at: string | null;
};

export type AccountNotificationsPageProps = {
    inbox: {
        data: CustomerNotification[];
        current_page: number;
        last_page: number;
        total: number;
        links: PaginationLink[];
    };
};
