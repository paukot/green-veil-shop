<script setup lang="ts">
import { computed } from 'vue';
import { useTimedFlag } from '@/composables/useTimedFlag';
import { CheckIcon, Share2Icon, ShoppingBagIcon } from '@lucide/vue';
import { QuantityInput } from '@/components/form';
import FavouriteButton from '@/components/storefront/FavouriteButton.vue';
import Button from '@/components/ui/Button.vue';
import IconButton from '@/components/ui/IconButton.vue';
import type { ProductDetail } from '@/types/storefront';

const props = defineProps<{
    product: ProductDetail;
    isInStock: boolean;
    /** Units of the selected variant left to sell, or null when stock is not tracked. */
    availableQuantity: number | null;
    /** True for a moment after the shopper adds to the bag. */
    justAdded: boolean;
}>();

const quantity = defineModel<number>('quantity', { required: true });

const emit = defineEmits<{
    (e: 'add'): void;
}>();

const maxQuantity = computed(() =>
    props.availableQuantity === null
        ? 99
        : Math.max(1, props.availableQuantity),
);

const { isOn: shareCopied, trigger: flashShareCopied } = useTimedFlag(2200);

/** The device's share sheet where there is one, otherwise the link goes to the clipboard. */
async function shareProduct() {
    if (typeof navigator === 'undefined') {
        return;
    }

    if (navigator.share) {
        try {
            await navigator.share({
                title: `${props.product.name} · Green Veil`,
                text:
                    props.product.short_description ||
                    `Discover ${props.product.name} at Green Veil.`,
                url: window.location.href,
            });
            return;
        } catch {
            // Cancelled or unsupported: fall back to copying the link.
        }
    }

    if (navigator.clipboard) {
        await navigator.clipboard.writeText(window.location.href);
        flashShareCopied();
    }
}
</script>

<template>
    <div
        class="flex items-center gap-2"
        role="group"
        aria-label="Purchase options"
    >
        <QuantityInput
            v-model="quantity"
            :label="product.name"
            :max="maxQuantity"
            :disabled="!isInStock"
        />
        <Button
            class="min-w-0 flex-1"
            :variant="justAdded ? 'secondary' : 'primary'"
            :disabled="!isInStock"
            @click="emit('add')"
        >
            <template #icon>
                <CheckIcon v-if="justAdded" class="size-4" aria-hidden="true" />
                <ShoppingBagIcon v-else class="size-4" aria-hidden="true" />
            </template>
            <!-- The visible text confirms the add; the accessible name stays put. -->
            <span class="sr-only">
                {{ isInStock ? 'Add to bag' : 'Sold out' }}
            </span>
            <span aria-hidden="true">
                {{
                    justAdded
                        ? 'Added to bag'
                        : isInStock
                          ? 'Add to bag'
                          : 'Sold out'
                }}
            </span>
        </Button>
        <span
            class="sr-only"
            role="status"
            aria-label="Purchase status"
            aria-live="polite"
        >
            {{ justAdded ? 'Added to bag' : shareCopied ? 'Link copied' : '' }}
        </span>
        <FavouriteButton
            :product-id="product.id"
            :product-name="product.name"
            variant="icon"
            class="border border-border-strong"
        />
        <IconButton
            label="Share product"
            variant="outline"
            class="hidden sm:inline-flex"
            @click="shareProduct"
        >
            <CheckIcon
                v-if="shareCopied"
                class="size-4 text-success-700"
                aria-hidden="true"
            />
            <Share2Icon v-else class="size-4" aria-hidden="true" />
        </IconButton>
    </div>
</template>
