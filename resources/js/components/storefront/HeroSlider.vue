<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
    ArrowRightIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    PauseIcon,
    PlayIcon,
} from '@lucide/vue';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { useCarousel } from '@/composables/useCarousel';
import type { HeroSlide } from '@/types/storefront';
import { cn, resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

const props = defineProps<{
    slides: HeroSlide[];
}>();

const {
    currentIndex,
    next: nextSlide,
    prev: prevSlide,
    goTo: goToSlide,
    pause,
    resume,
} = useCarousel({
    itemCount: computed(() => props.slides.length),
    intervalMs: 7000,
});

/** Paused by the viewer (button), as opposed to the temporary pause on hover or focus. */
const isPausedByUser = ref(false);

function togglePlayback(): void {
    isPausedByUser.value = !isPausedByUser.value;

    if (isPausedByUser.value) {
        pause();
    } else {
        resume();
    }
}

function pauseTemporarily(): void {
    pause();
}

function resumeUnlessPausedByUser(): void {
    if (!isPausedByUser.value) {
        resume();
    }
}

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        isPausedByUser.value = true;
        pause();
    }
});
</script>

<template>
    <section
        v-if="slides.length > 0"
        aria-roledescription="carousel"
        aria-label="Featured collections"
        @mouseenter="pauseTemporarily"
        @mouseleave="resumeUnlessPausedByUser"
        @focusin="pauseTemporarily"
        @focusout="resumeUnlessPausedByUser"
    >
        <Container>
            <div
                class="grid overflow-hidden rounded-2xl border border-border bg-surface-raised shadow-satin lg:grid-cols-2"
            >
                <!-- Image -->
                <div
                    class="relative aspect-4/3 bg-surface-elevated lg:aspect-auto lg:min-h-136"
                >
                    <img
                        v-for="(slide, index) in slides"
                        :key="slide.id"
                        :src="resolveStorageUrl(slide.image)"
                        :srcset="slide.image_srcset ?? undefined"
                        sizes="(min-width: 1024px) 60rem, 100vw"
                        :alt="slide.alt_text || slide.title || ''"
                        loading="lazy"
                        :aria-hidden="index !== currentIndex"
                        :class="
                            cn(
                                'absolute inset-0 size-full object-cover transition-opacity duration-700',
                                index === currentIndex
                                    ? 'opacity-100'
                                    : 'opacity-0',
                            )
                        "
                        @error="showPlaceholderOnError"
                    />
                </div>

                <!-- Copy and controls -->
                <div class="flex flex-col justify-between gap-8 p-6 lg:p-12">
                    <!-- Slides share one grid cell, so the panel is as tall as the longest and never jumps. -->
                    <div
                        class="my-auto grid"
                        :aria-live="isPausedByUser ? 'polite' : 'off'"
                    >
                        <div
                            v-for="(slide, index) in slides"
                            :key="slide.id"
                            role="group"
                            aria-roledescription="slide"
                            :aria-label="`${index + 1} of ${slides.length}`"
                            :class="
                                cn(
                                    'col-start-1 row-start-1 flex flex-col items-start gap-6 transition-[opacity,visibility]',
                                    index === currentIndex
                                        ? 'visible opacity-100'
                                        : 'invisible opacity-0',
                                )
                            "
                        >
                            <h2
                                v-if="slide.title"
                                class="font-serif text-4xl tracking-tight text-balance text-ink lg:text-5xl"
                            >
                                {{ slide.title }}
                            </h2>
                            <p
                                v-if="slide.subtitle"
                                class="max-w-md text-base text-pretty text-ink-muted"
                            >
                                {{ slide.subtitle }}
                            </p>
                            <Button
                                v-if="slide.url"
                                :href="slide.url"
                                :as="
                                    slide.url_opens_in_new_tab ? 'a' : undefined
                                "
                                :target="
                                    slide.url_opens_in_new_tab
                                        ? '_blank'
                                        : undefined
                                "
                                :rel="
                                    slide.url_opens_in_new_tab
                                        ? 'noopener'
                                        : undefined
                                "
                                variant="outline"
                            >
                                {{ slide.button_label || 'Shop now' }}
                                <template #trailing>
                                    <ArrowRightIcon
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </template>
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="slides.length > 1"
                        class="flex items-center gap-4"
                    >
                        <div class="flex items-center gap-2">
                            <IconButton
                                label="Previous slide"
                                variant="outline"
                                @click="prevSlide"
                            >
                                <ChevronLeftIcon
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </IconButton>
                            <IconButton
                                label="Next slide"
                                variant="outline"
                                @click="nextSlide"
                            >
                                <ChevronRightIcon
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </IconButton>
                        </div>

                        <div class="flex flex-1 items-center gap-2">
                            <button
                                v-for="(slide, index) in slides"
                                :key="slide.id"
                                type="button"
                                class="group flex h-8 flex-1 items-center"
                                :aria-label="`Show slide ${index + 1}`"
                                :aria-current="
                                    index === currentIndex ? 'true' : undefined
                                "
                                @click="goToSlide(index)"
                            >
                                <span
                                    :class="
                                        cn(
                                            'h-px w-full transition-colors',
                                            index === currentIndex
                                                ? 'bg-ink'
                                                : 'bg-border-strong group-hover:bg-ink-faint',
                                        )
                                    "
                                />
                            </button>
                        </div>

                        <IconButton
                            :label="
                                isPausedByUser
                                    ? 'Play slideshow'
                                    : 'Pause slideshow'
                            "
                            @click="togglePlayback"
                        >
                            <PlayIcon
                                v-if="isPausedByUser"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <PauseIcon
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                        </IconButton>
                    </div>
                </div>
            </div>
        </Container>
    </section>
</template>
