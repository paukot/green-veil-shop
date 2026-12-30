<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Container from '@/components/ui/Container.vue';
import { Link } from '@inertiajs/vue3';
import type { CheckoutCancelPageProps } from '@/types/storefront';
import { retry as checkoutRetry } from '@/actions/App/Http/Controllers/CheckoutResultController';
import { index as cartIndex } from '@/routes/cart';
import { CircleAlertIcon } from '@lucide/vue';

defineProps<CheckoutCancelPageProps>();
</script>

<template>
    <SeoHead :title="`Order ${order.number} Cancelled`" noindex />

    <Container size="narrow" class="py-16 lg:py-24">
        <Card padding="lg" class="flex flex-col items-center gap-6 text-center">
            <span
                class="flex size-16 items-center justify-center rounded-lg bg-accent-tint text-accent"
            >
                <CircleAlertIcon class="size-6" aria-hidden="true" />
            </span>
            <Badge tone="warning">Payment incomplete</Badge>
            <div class="flex flex-col gap-3">
                <h1
                    class="font-serif text-4xl tracking-tight text-balance text-ink lg:text-5xl"
                >
                    Your order wasn't finalised
                </h1>
                <p class="max-w-md text-base text-pretty text-ink-muted">
                    No payment was taken for order
                    <span
                        class="font-semibold whitespace-nowrap text-ink tabular-nums"
                        >{{ order.number }}</span
                    >
                    (<span class="tabular-nums">{{
                        order.total.formatted
                    }}</span
                    >). Your items are still reserved if you'd like to try again
                    or choose another way to pay.
                </p>
            </div>
            <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                <Link
                    :href="checkoutRetry.url(order.public_id)"
                    method="post"
                    as="button"
                    class="inline-flex h-12 items-center justify-center rounded-lg bg-accent px-8 text-sm font-semibold text-on-accent transition-colors hover:bg-accent-hover"
                >
                    Try payment again
                </Link>
                <Button :href="cartIndex.url()" variant="outline" size="lg">
                    Return to bag
                </Button>
            </div>
        </Card>
    </Container>
</template>
