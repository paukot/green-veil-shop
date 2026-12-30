<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import {
    ChevronLeftIcon,
    ChevronRightIcon,
    XIcon,
    ZoomInIcon,
    ZoomOutIcon,
} from '@lucide/vue';
import Badge from '@/components/ui/Badge.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { useDialogBehaviour } from '@/composables/useDialogBehaviour';
import type { GalleryImage } from '@/composables/useProductVariant';
import { cn, resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

const props = defineProps<{
    images: GalleryImage[];
    productName: string;
    discountPercentage?: number | null;
    class?: string;
}>();

const activeIndex = defineModel<number>('activeIndex', { default: 0 });
const isLightboxOpen = ref(false);
const isZoomed = ref(false);
const lightboxPanel = ref<HTMLElement | null>(null);

const activeImage = computed(() => {
    if (props.images.length === 0) return null;
    return props.images[activeIndex.value] || props.images[0];
});

/** The alt text, plus the position when there are several, so the shown image can be told apart. */
const mainImageAlt = computed(() => {
    const alt = activeImage.value?.alt_text || props.productName;

    return props.images.length > 1
        ? `${alt} (image ${activeIndex.value + 1} of ${props.images.length})`
        : alt;
});

function openLightbox() {
    if (!activeImage.value) return;
    isZoomed.value = false;
    isLightboxOpen.value = true;
}

function closeLightbox() {
    isLightboxOpen.value = false;
    isZoomed.value = false;
}

useDialogBehaviour(isLightboxOpen, lightboxPanel, closeLightbox);

function nextImage() {
    if (props.images.length <= 1) return;
    activeIndex.value = (activeIndex.value + 1) % props.images.length;
}

function prevImage() {
    if (props.images.length <= 1) return;
    activeIndex.value =
        (activeIndex.value - 1 + props.images.length) % props.images.length;
}

function handleArrowKeys(e: KeyboardEvent) {
    if (!isLightboxOpen.value) return;
    if (e.key === 'ArrowRight') nextImage();
    if (e.key === 'ArrowLeft') prevImage();
}

// Teleported lightbox is client-only, so it never takes part in SSR hydration.
const isMounted = ref(false);

onMounted(() => {
    isMounted.value = true;
    window.addEventListener('keydown', handleArrowKeys);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleArrowKeys);
});
</script>

<template>
    <div
        :class="cn('relative', props.class)"
        role="group"
        aria-label="Product gallery"
    >
        <!--
            The whole photo on its linen mat. On short screens the mat gives up height, not the
            photo: it is contained, so nothing is ever cropped.
        -->
        <button
            type="button"
            class="group relative block aspect-square w-full cursor-zoom-in bg-mat-light focus-visible:-outline-offset-4 lg:max-h-[calc(100svh-var(--sticky-offset)-3rem)]"
            :aria-label="`Enlarge image of ${productName}`"
            @click="openLightbox"
        >
            <span class="block size-full overflow-hidden">
                <img
                    v-if="activeImage"
                    :src="resolveStorageUrl(activeImage.path)"
                    :srcset="activeImage.srcset ?? undefined"
                    sizes="(min-width: 1024px) 36rem, 100vw"
                    :alt="mainImageAlt"
                    fetchpriority="high"
                    class="size-full object-contain transition-transform group-hover:scale-103"
                    @error="showPlaceholderOnError"
                />
            </span>
            <Badge
                v-if="discountPercentage"
                tone="inverse"
                class="absolute top-4 left-4"
            >
                Save {{ discountPercentage }}%
            </Badge>
            <span
                v-if="activeImage"
                class="pointer-events-none absolute top-4 right-4 flex size-10 items-center justify-center rounded-lg bg-surface-raised/90 text-ink shadow-sm"
                aria-hidden="true"
            >
                <ZoomInIcon class="size-4" />
            </span>
        </button>

        <!-- Thumbnails sit over the photo's lower edge -->
        <div
            v-if="images.length > 1"
            class="pointer-events-none absolute inset-x-4 bottom-4 flex justify-center"
        >
            <div
                role="group"
                aria-label="Product images"
                class="pointer-events-auto scrollbar-none flex gap-1 overflow-x-auto rounded-lg bg-surface/75 p-1 backdrop-blur-md"
            >
                <button
                    v-for="(img, idx) in images"
                    :key="img.id"
                    type="button"
                    :class="
                        cn(
                            'size-12 shrink-0 overflow-hidden rounded-md border-2 transition lg:size-14',
                            activeIndex === idx
                                ? 'border-accent'
                                : 'border-transparent opacity-70 hover:opacity-100',
                        )
                    "
                    :aria-label="`Show image ${idx + 1} of ${images.length}`"
                    :aria-pressed="activeIndex === idx"
                    @click="activeIndex = idx"
                >
                    <img
                        :src="resolveStorageUrl(img.path)"
                        :srcset="img.srcset ?? undefined"
                        sizes="4rem"
                        alt=""
                        loading="lazy"
                        class="size-full object-cover"
                        @error="showPlaceholderOnError"
                    />
                </button>
            </div>
        </div>

        <!-- Lightbox -->
        <Teleport v-if="isMounted" to="body">
            <Transition
                enter-active-class="transition-opacity duration-200 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isLightboxOpen && activeImage"
                    ref="lightboxPanel"
                    class="fixed inset-0 z-50 flex flex-col gap-4 bg-surface/95 p-4 text-ink backdrop-blur-md sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="`Images of ${productName}`"
                    tabindex="-1"
                >
                    <div class="flex items-center justify-between gap-4">
                        <p
                            class="truncate text-sm"
                            role="status"
                            aria-label="Image position"
                        >
                            <span class="tabular-nums">
                                {{ activeIndex + 1 }} / {{ images.length }}
                            </span>
                            <span class="ml-4 hidden text-ink-muted sm:inline">
                                {{ productName }}
                            </span>
                        </p>
                        <div class="flex items-center gap-2">
                            <IconButton
                                :label="isZoomed ? 'Fit to screen' : 'Zoom in'"
                                class="text-ink hover:bg-ink/10"
                                @click="isZoomed = !isZoomed"
                            >
                                <ZoomOutIcon
                                    v-if="isZoomed"
                                    class="size-6"
                                    aria-hidden="true"
                                />
                                <ZoomInIcon
                                    v-else
                                    class="size-6"
                                    aria-hidden="true"
                                />
                            </IconButton>
                            <IconButton
                                label="Close"
                                class="text-ink hover:bg-ink/10"
                                @click="closeLightbox"
                            >
                                <XIcon class="size-6" aria-hidden="true" />
                            </IconButton>
                        </div>
                    </div>

                    <div
                        class="relative flex min-h-0 flex-1 items-center justify-center"
                    >
                        <IconButton
                            v-if="images.length > 1"
                            label="Previous image"
                            class="absolute left-0 z-10 bg-surface/60 text-ink hover:bg-surface-elevated"
                            @click="prevImage"
                        >
                            <ChevronLeftIcon
                                class="size-6"
                                aria-hidden="true"
                            />
                        </IconButton>

                        <div
                            :class="
                                cn(
                                    'flex size-full items-center justify-center',
                                    isZoomed
                                        ? 'overflow-auto'
                                        : 'overflow-hidden',
                                )
                            "
                            @click.self="closeLightbox"
                        >
                            <img
                                :src="resolveStorageUrl(activeImage.path)"
                                :alt="activeImage.alt_text || productName"
                                :class="
                                    cn(
                                        'rounded-2xl transition-transform duration-300',
                                        isZoomed
                                            ? 'max-w-none scale-150 cursor-zoom-out'
                                            : 'max-h-full max-w-full cursor-zoom-in object-contain',
                                    )
                                "
                                @click="isZoomed = !isZoomed"
                            />
                        </div>

                        <IconButton
                            v-if="images.length > 1"
                            label="Next image"
                            class="absolute right-0 z-10 bg-surface/60 text-ink hover:bg-surface-elevated"
                            @click="nextImage"
                        >
                            <ChevronRightIcon
                                class="size-6"
                                aria-hidden="true"
                            />
                        </IconButton>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
