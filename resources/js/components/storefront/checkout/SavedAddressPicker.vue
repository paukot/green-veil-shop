<script setup lang="ts">
import { PhoneIcon, PlusIcon } from '@lucide/vue';
import Badge from '@/components/ui/Badge.vue';
import { cn } from '@/lib/utils';
import type { SavedAddressItem } from '@/types/storefront';

defineProps<{
    addresses: SavedAddressItem[];
    /** The saved address in use, or null while the shopper types a new one. */
    selectedId: number | null;
    maxAddresses: number;
}>();

const emit = defineEmits<{
    (e: 'select', address: SavedAddressItem): void;
    (e: 'new'): void;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-3"
        role="group"
        aria-label="Saved shipping addresses"
    >
        <p class="flex items-baseline justify-between gap-4 text-sm">
            <span class="font-medium text-ink">Saved addresses</span>
            <span class="text-xs text-ink-subtle">
                {{ addresses.length }} of {{ maxAddresses }} saved
            </span>
        </p>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <button
                v-for="address in addresses"
                :key="address.id"
                type="button"
                :aria-label="`${address.label} — ${address.recipient_name}, ${address.formatted}`"
                :aria-pressed="selectedId === address.id"
                :class="
                    cn(
                        'flex h-full flex-col gap-2 rounded-lg border p-4 text-left transition-colors',
                        selectedId === address.id
                            ? 'border-rose-700 bg-rose-50 ring-1 ring-rose-700'
                            : 'border-border-strong bg-surface-raised hover:border-cream-400',
                    )
                "
                @click="emit('select', address)"
            >
                <span class="flex flex-wrap items-center gap-2">
                    <Badge>{{ address.label }}</Badge>
                    <Badge v-if="address.is_default" tone="brand">
                        Default
                    </Badge>
                </span>
                <span class="text-sm font-medium text-ink">
                    {{ address.recipient_name }}
                </span>
                <span class="line-clamp-2 text-xs text-ink-muted">
                    {{ address.formatted }}
                </span>
                <span
                    v-if="address.phone"
                    class="mt-auto flex items-center gap-2 text-xs text-ink-subtle"
                >
                    <PhoneIcon class="size-3" aria-hidden="true" />
                    {{ address.phone }}
                </span>
            </button>

            <button
                type="button"
                :aria-pressed="selectedId === null"
                :class="
                    cn(
                        'flex h-full min-h-32 flex-col items-center justify-center gap-2 rounded-lg border border-dashed p-4 text-center transition-colors',
                        selectedId === null
                            ? 'border-rose-700 bg-rose-50'
                            : 'border-border-strong hover:border-cream-400',
                    )
                "
                @click="emit('new')"
            >
                <span
                    class="flex size-8 items-center justify-center rounded-full bg-surface-sunken text-ink"
                >
                    <PlusIcon class="size-4" aria-hidden="true" />
                </span>
                <span class="text-sm font-medium text-ink">
                    Use a new address
                </span>
            </button>
        </div>
    </div>
</template>
