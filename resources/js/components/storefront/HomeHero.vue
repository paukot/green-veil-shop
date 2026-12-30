<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import { index as productsIndex } from '@/routes/products';
import type { HeroSlide } from '@/types/storefront';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

/** The still opening of the homepage. Its photo is borrowed from the slides managed in the admin. */
defineProps<{
    photo?: Pick<HeroSlide, 'image' | 'image_srcset' | 'alt_text'>;
}>();
</script>

<template>
    <section
        aria-labelledby="home-hero-heading"
        class="relative isolate overflow-hidden border-b border-border"
    >
        <!-- Decoration: the wordmark runs behind the photo and is cut off by the edge below. -->
        <svg
            viewBox="0 0 1000 150"
            class="absolute inset-x-0 bottom-0 -z-10 block w-full fill-surface-elevated"
            aria-hidden="true"
        >
            <text
                x="500"
                y="172"
                text-anchor="middle"
                textLength="984"
                lengthAdjust="spacingAndGlyphs"
                class="font-serif text-[210px]"
            >
                Green Veil
            </text>
        </svg>

        <Container
            class="grid gap-10 pt-10 pb-[10vw] lg:grid-cols-12 lg:gap-12 lg:pt-12 lg:pb-12"
        >
            <div
                class="flex flex-col items-start gap-6 lg:col-span-7 lg:pt-8 lg:pb-[11vw] 2xl:pb-44"
            >
                <h1
                    id="home-hero-heading"
                    class="font-serif text-5xl tracking-tight text-balance text-ink lg:text-7xl"
                >
                    Quiet care that rests like a
                    <em class="text-accent not-italic">veil.</em>
                </h1>
                <p
                    class="max-w-md text-base text-pretty text-ink-muted lg:text-lg"
                >
                    Cleansers, creams, colour and scent for an unhurried
                    routine, morning and night.
                </p>
                <Button :href="productsIndex.url()" size="lg">
                    Shop collection
                </Button>
            </div>

            <div
                v-if="photo"
                class="relative aspect-4/3 overflow-hidden rounded-2xl bg-surface-elevated sm:aspect-video lg:col-span-5 lg:aspect-auto"
            >
                <img
                    :src="resolveStorageUrl(photo.image)"
                    :srcset="photo.image_srcset ?? undefined"
                    sizes="(min-width: 1024px) 60rem, 100vw"
                    :alt="photo.alt_text ?? ''"
                    class="absolute inset-0 size-full object-cover"
                    fetchpriority="high"
                    @error="showPlaceholderOnError"
                />
            </div>
        </Container>
    </section>
</template>
