import { computed, ref } from 'vue';
import type { ProductDetail, ProductVariantItem } from '@/types/storefront';

export type GalleryImage = {
    id: number | string;
    path: string;
    srcset?: string | null;
    alt_text?: string | null;
};

/**
 * The variant a shopper is looking at on a product page, and everything that follows from
 * it: price, stock and which gallery image is showing. Starts on the product's default variant.
 */
export function useProductVariant(product: () => ProductDetail) {
    const selectedVariant = ref<ProductVariantItem | null>(
        product().variants?.find(
            (variant) => variant.id === product().default_variant_id,
        ) ??
            product().variants?.[0] ??
            null,
    );

    const activeImageIndex = ref(0);

    const currentPrice = computed(
        () => selectedVariant.value?.price ?? product().price,
    );

    const currentComparePrice = computed(() =>
        selectedVariant.value
            ? (selectedVariant.value.compare_at_price ?? null)
            : (product().compare_at_price ?? null),
    );

    const isInStock = computed(
        () => selectedVariant.value?.is_in_stock ?? product().is_in_stock,
    );

    /** Units the selected variant can still sell, or null when stock is not tracked. */
    const availableQuantity = computed(
        () => selectedVariant.value?.available_quantity ?? null,
    );

    const unitPriceLabel = computed(
        () =>
            selectedVariant.value?.formatted_unit_price ??
            product().formatted_unit_price,
    );

    /** The main image, then the gallery, then any variant image not already shown. */
    const images = computed<GalleryImage[]>(() => {
        const current = product();
        const list: GalleryImage[] = [];

        if (current.main_image) {
            list.push({
                id: 'main',
                path: current.main_image,
                srcset: current.main_image_srcset,
                alt_text: current.name,
            });
        }

        for (const image of current.images ?? []) {
            if (image.path !== current.main_image) {
                list.push(image);
            }
        }

        for (const variant of current.variants ?? []) {
            if (
                variant.image &&
                !list.some((item) => item.path === variant.image)
            ) {
                list.push({
                    id: `variant-${variant.id}`,
                    path: variant.image,
                    alt_text: `${current.name} - ${variant.name}`,
                });
            }
        }

        return list;
    });

    /** Pick a variant and bring its own photo, if it has one, into view. */
    function selectVariant(variant: ProductVariantItem): void {
        selectedVariant.value = variant;

        if (!variant.image) {
            return;
        }

        const index = images.value.findIndex(
            (image) => image.path === variant.image,
        );

        if (index !== -1) {
            activeImageIndex.value = index;
        }
    }

    return {
        selectedVariant,
        activeImageIndex,
        currentPrice,
        currentComparePrice,
        isInStock,
        availableQuantity,
        unitPriceLabel,
        images,
        selectVariant,
    };
}
