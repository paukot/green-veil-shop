<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed } from 'vue';

import { home } from '@/routes';
import { index as productsIndex } from '@/routes/products';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';

const props = defineProps<{
    status: number;
    message?: string;
}>();

const title = computed(() => {
    switch (props.status) {
        case 404:
            return 'Page Not Found';
        case 403:
            return 'Access Restricted';
        case 503:
            return 'Sanctuary Under Maintenance';
        default:
            return 'Something Went Wrong';
    }
});

const description = computed(() => {
    if (props.message) return props.message;
    switch (props.status) {
        case 404:
            return 'The product or page you are looking for may have been moved or is no longer available.';
        case 403:
            return 'You do not have permission to access this page.';
        case 503:
            return 'We are currently updating our store. Please visit us again shortly.';
        default:
            return 'An unexpected issue occurred while preparing your request. Please try again in a moment.';
    }
});
</script>

<template>
    <SeoHead :title="`${status} — ${title}`" noindex />

    <Container size="narrow" class="py-16 lg:py-24">
        <div class="flex flex-col items-center gap-6 text-center">
            <p
                class="font-serif text-8xl leading-none tracking-tight text-accent tabular-nums lg:text-display"
                aria-hidden="true"
            >
                {{ status }}
            </p>
            <div class="flex flex-col gap-3">
                <h1
                    class="font-serif text-4xl tracking-tight text-balance text-ink lg:text-5xl"
                >
                    {{ title }}
                </h1>
                <p
                    class="mx-auto max-w-md text-base text-pretty text-ink-muted"
                >
                    {{ description }}
                </p>
            </div>
            <div
                class="flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row"
            >
                <Button :href="home.url()" size="lg"> Back to home </Button>
                <Button :href="productsIndex.url()" variant="outline" size="lg">
                    Browse products
                </Button>
            </div>
        </div>
    </Container>
</template>
