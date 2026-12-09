<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import type { Money } from '@/types/storefront';

const props = defineProps<{
    productName: string;
    price: Money | null;
    isInStock: boolean;
    justAdded: boolean;
    /** The page's own add-to-bag controls: the bar shows once they scroll out of view. */
    watchTarget: HTMLElement | null;
}>();

const emit = defineEmits<{
    (e: 'add'): void;
}>();

const isVisible = ref(false);
let observer: IntersectionObserver | null = null;

/**
 * The root is stretched far below the viewport, so the controls only stop intersecting once
 * they have scrolled past the top edge. A jump scroll (anchor link, back to top, fast fling)
 * always crosses that edge and fires, whereas a viewport-sized root is skipped over entirely.
 */
watch(
    () => props.watchTarget,
    (target) => {
        observer?.disconnect();
        observer = null;

        if (!target || typeof IntersectionObserver === 'undefined') {
            return;
        }

        observer = new IntersectionObserver(
            ([entry]) => {
                isVisible.value = entry ? !entry.isIntersecting : false;
            },
            { rootMargin: '0px 0px 100000px 0px', threshold: 0 },
        );
        observer.observe(target);
    },
    { immediate: true, flush: 'post' },
);

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Transition
        enter-active-class="transition-transform duration-300 ease-out"
        enter-from-class="translate-y-full"
        leave-active-class="transition-transform duration-200 ease-in"
        leave-to-class="translate-y-full"
    >
        <div
            v-if="isVisible"
            role="region"
            aria-label="Quick add to bag"
            class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface-raised/95 pb-[env(safe-area-inset-bottom)] shadow-lg backdrop-blur-md lg:hidden"
        >
            <Container class="flex h-16 items-center justify-between gap-4">
                <div class="flex min-w-0 flex-col">
                    <p class="truncate text-sm font-medium text-ink">
                        {{ productName }}
                    </p>
                    <p class="text-sm font-semibold text-ink tabular-nums">
                        {{ price?.formatted }}
                    </p>
                </div>
                <Button
                    size="sm"
                    :variant="justAdded ? 'secondary' : 'primary'"
                    :disabled="!isInStock"
                    @click="emit('add')"
                >
                    <span class="sr-only">
                        {{ isInStock ? 'Add to bag' : 'Sold out' }}
                    </span>
                    <span aria-hidden="true">
                        {{
                            justAdded
                                ? 'Added'
                                : isInStock
                                  ? 'Add to bag'
                                  : 'Sold out'
                        }}
                    </span>
                </Button>
            </Container>
        </div>
    </Transition>
</template>
