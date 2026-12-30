import { Head, usePage } from '@inertiajs/vue3';
import { computed, defineComponent, h } from 'vue';
import type { PropType, VNode } from 'vue';
import { absoluteUrl, serializeJsonLd } from '@/lib/seo';
import type { JsonLdNode } from '@/lib/seo';
import type { SharedProps } from '@/types/storefront';

const DEFAULT_DESCRIPTION =
    'Skincare, makeup, hair care, body care and fragrance from Green Veil and other brands. See ingredients, directions and delivery prices before you order.';

export type ExtraMetaTag = { property: string; content: string };

/**
 * Everything a page puts in <head> for search engines and link previews: the title, the
 * description, a canonical URL, Open Graph and Twitter cards, `noindex` for private pages and
 * a JSON-LD graph. Written as a render function because Inertia's <Head> only renders plain
 * elements, and a template cannot emit a <script> tag.
 */
export default defineComponent({
    name: 'SeoHead',
    props: {
        title: { type: String, required: true },
        description: { type: String as PropType<string | null>, default: null },
        /** Path or absolute URL of the preview image. */
        image: { type: String as PropType<string | null>, default: null },
        type: {
            type: String as PropType<'website' | 'product'>,
            default: 'website',
        },
        /** Private, per-visitor or transactional pages: keep them out of search results. */
        noindex: { type: Boolean, default: false },
        /** Defaults to the current path, keeping only a `page` beyond the first. */
        canonical: { type: String as PropType<string | null>, default: null },
        jsonLd: {
            type: Array as PropType<JsonLdNode[]>,
            default: () => [],
        },
        /** Extra Open Graph properties, e.g. a product's price. */
        meta: {
            type: Array as PropType<ExtraMetaTag[]>,
            default: () => [],
        },
    },
    setup(props) {
        const page = usePage<SharedProps>();
        const appUrl = computed(() => page.props.app_url);
        const siteName = computed(() => page.props.name || 'Green Veil');
        const fullTitle = computed(() => `${props.title} · ${siteName.value}`);
        const description = computed(() =>
            (props.description || DEFAULT_DESCRIPTION).slice(0, 300),
        );

        const canonicalUrl = computed(() => {
            if (props.canonical) {
                return absoluteUrl(appUrl.value, props.canonical);
            }

            const current = new URL(page.url, `${appUrl.value}/`);
            const pageNumber = current.searchParams.get('page');
            const canonical = new URL(current.pathname, `${appUrl.value}/`);

            if (pageNumber && pageNumber !== '1') {
                canonical.searchParams.set('page', pageNumber);
            }

            return canonical.toString();
        });

        const imageUrl = computed(() =>
            props.image ? absoluteUrl(appUrl.value, props.image) : null,
        );

        function tags(): VNode[] {
            const nodes: VNode[] = [
                h('meta', {
                    name: 'description',
                    content: description.value,
                }),
            ];

            if (props.noindex) {
                nodes.push(
                    h('meta', { name: 'robots', content: 'noindex, nofollow' }),
                );
            } else {
                nodes.push(
                    h('link', { rel: 'canonical', href: canonicalUrl.value }),
                );
            }

            nodes.push(
                h('meta', {
                    property: 'og:site_name',
                    content: siteName.value,
                }),
                h('meta', { property: 'og:title', content: fullTitle.value }),
                h('meta', {
                    property: 'og:description',
                    content: description.value,
                }),
                h('meta', { property: 'og:type', content: props.type }),
                h('meta', { property: 'og:url', content: canonicalUrl.value }),
                h('meta', {
                    name: 'twitter:card',
                    content: imageUrl.value ? 'summary_large_image' : 'summary',
                }),
                h('meta', { name: 'twitter:title', content: fullTitle.value }),
                h('meta', {
                    name: 'twitter:description',
                    content: description.value,
                }),
            );

            if (imageUrl.value) {
                nodes.push(
                    h('meta', {
                        property: 'og:image',
                        content: imageUrl.value,
                    }),
                    h('meta', {
                        name: 'twitter:image',
                        content: imageUrl.value,
                    }),
                );
            }

            for (const tag of props.meta) {
                nodes.push(
                    h('meta', { property: tag.property, content: tag.content }),
                );
            }

            if (props.jsonLd.length > 0) {
                nodes.push(
                    h(
                        'script',
                        { type: 'application/ld+json' },
                        serializeJsonLd(props.jsonLd),
                    ),
                );
            }

            return nodes;
        }

        return () => h(Head, { title: props.title }, { default: tags });
    },
});
