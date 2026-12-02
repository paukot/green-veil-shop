import type {
    BreadcrumbItem,
    Money,
    ProductDetail,
    ReviewItem,
} from '@/types/storefront';

/** One schema.org node, without its `@context` (SeoHead adds it once for the whole graph). */
export type JsonLdNode = { '@type': string } & Record<string, unknown>;

/** A path or URL made absolute against the site's own URL. */
export function absoluteUrl(appUrl: string, pathOrUrl: string): string {
    return new URL(pathOrUrl, `${appUrl}/`).toString();
}

/** schema.org prices are plain decimals in the currency's major unit: "12.50". */
function decimalPrice(amount: Money): string {
    return (amount.cents / 100).toFixed(2);
}

export function organizationJsonLd(name: string, appUrl: string): JsonLdNode {
    return {
        '@type': 'Organization',
        '@id': `${appUrl}/#organization`,
        name,
        url: appUrl,
        logo: absoluteUrl(appUrl, '/apple-touch-icon.png'),
    };
}

/** Lets search engines offer a search box that lands on the catalogue's own search. */
export function websiteJsonLd(name: string, appUrl: string): JsonLdNode {
    return {
        '@type': 'WebSite',
        '@id': `${appUrl}/#website`,
        name,
        url: appUrl,
        publisher: { '@id': `${appUrl}/#organization` },
        potentialAction: {
            '@type': 'SearchAction',
            target: {
                '@type': 'EntryPoint',
                urlTemplate: `${appUrl}/products?q={search_term_string}`,
            },
            'query-input': 'required name=search_term_string',
        },
    };
}

export function breadcrumbJsonLd(
    items: BreadcrumbItem[],
    appUrl: string,
): JsonLdNode {
    return {
        '@type': 'BreadcrumbList',
        itemListElement: items.map((item, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name: item.name,
            item: absoluteUrl(appUrl, item.url),
        })),
    };
}

/**
 * A product with its offer (or price range across variants), rating and the reviews already
 * on the page. Only approved reviews reach the page, so all of them may be marked up.
 */
export function productJsonLd(
    product: ProductDetail,
    url: string,
    appUrl: string,
    reviews: ReviewItem[],
): JsonLdNode {
    const variants = product.variants ?? [];
    const prices = variants.map((variant) => variant.price);
    const currency = prices[0]?.currency ?? product.price?.currency;
    const availability = product.is_in_stock
        ? 'https://schema.org/InStock'
        : 'https://schema.org/OutOfStock';
    const defaultVariant =
        variants.find((variant) => variant.id === product.default_variant_id) ??
        variants[0];

    const images = [
        product.main_image,
        ...product.images.map((image) => image.path),
    ]
        .filter((image): image is string => Boolean(image))
        .filter((image, index, all) => all.indexOf(image) === index)
        .slice(0, 5)
        .map((image) => absoluteUrl(appUrl, image));

    let offers: Record<string, unknown> | undefined;

    if (prices.length > 1) {
        const cents = prices.map((price) => price.cents);
        offers = {
            '@type': 'AggregateOffer',
            priceCurrency: currency,
            lowPrice: (Math.min(...cents) / 100).toFixed(2),
            highPrice: (Math.max(...cents) / 100).toFixed(2),
            offerCount: prices.length,
            availability,
        };
    } else if (defaultVariant ?? product.price) {
        offers = {
            '@type': 'Offer',
            url,
            priceCurrency: currency,
            price: decimalPrice(defaultVariant?.price ?? product.price!),
            availability,
            itemCondition: 'https://schema.org/NewCondition',
        };
    }

    return {
        '@type': 'Product',
        name: product.name,
        description:
            product.short_description ?? product.description ?? undefined,
        url,
        image: images,
        sku: defaultVariant?.sku,
        brand: product.brand
            ? { '@type': 'Brand', name: product.brand.name }
            : undefined,
        category: product.category?.name,
        offers,
        aggregateRating:
            product.rating_count > 0 && product.rating_avg !== null
                ? {
                      '@type': 'AggregateRating',
                      ratingValue: product.rating_avg.toFixed(1),
                      reviewCount: product.rating_count,
                      bestRating: 5,
                      worstRating: 1,
                  }
                : undefined,
        review:
            reviews.length > 0
                ? reviews.map((review) => ({
                      '@type': 'Review',
                      name: review.title ?? undefined,
                      reviewBody: review.body,
                      datePublished: review.created_at?.slice(0, 10),
                      author: { '@type': 'Person', name: review.author },
                      reviewRating: {
                          '@type': 'Rating',
                          ratingValue: review.rating,
                          bestRating: 5,
                          worstRating: 1,
                      },
                  }))
                : undefined,
    };
}

/**
 * The graph as a `<script type="application/ld+json">` body. JSON.stringify leaves `<` alone,
 * so a product name containing `</script>` could end the tag early; `<` is the same
 * character to a JSON parser and inert to the HTML one.
 */
export function serializeJsonLd(nodes: JsonLdNode[]): string {
    return JSON.stringify({
        '@context': 'https://schema.org',
        '@graph': nodes,
    }).replace(/</g, '\\u003c');
}
