<script setup lang="ts">
import { InfiniteScroll, Link } from '@inertiajs/vue3';
import { BadgeCheckIcon, MessageSquareTextIcon } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import ReviewForm from '@/components/storefront/reviews/ReviewForm.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StarRating from '@/components/ui/StarRating.vue';
import { formatDate } from '@/lib/utils';
import { login } from '@/routes';
import type {
    ReviewItem,
    ReviewState,
    ReviewSummary,
} from '@/types/storefront';

const props = defineProps<{
    productSlug: string;
    productName: string;
    reviews: { data: ReviewItem[] };
    /** Deferred, with `state`: the list stays server-rendered while these load. */
    summary?: ReviewSummary;
    state?: ReviewState;
}>();

const isWriting = ref(false);
const formHeading = ref<HTMLElement | null>(null);

const average = computed(() => props.summary?.average ?? 0);

const histogram = computed(() =>
    [5, 4, 3, 2, 1].map((stars) => {
        const count = props.summary?.histogram[stars] ?? 0;

        return {
            stars,
            count,
            percent: props.summary?.count
                ? Math.round((count / props.summary.count) * 100)
                : 0,
        };
    }),
);

async function startWriting() {
    isWriting.value = true;
    await nextTick();
    formHeading.value?.focus();
}
</script>

<template>
    <section
        id="reviews"
        class="scroll-mt-24 border-t border-border pt-12 lg:pt-16"
        aria-labelledby="reviews-heading"
    >
        <PageHeader
            level="section"
            heading-id="reviews-heading"
            eyebrow="Verified buyers"
            title="Reviews"
        />

        <div class="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-16">
            <!-- Summary and call to action -->
            <div
                v-if="summary && state"
                class="flex flex-col gap-6 lg:col-span-4"
            >
                <div v-if="summary.count > 0" class="flex flex-col gap-4">
                    <div class="flex items-end gap-3">
                        <p
                            class="font-serif text-5xl leading-none text-ink tabular-nums"
                        >
                            {{ average.toFixed(1) }}
                        </p>
                        <div class="flex flex-col gap-1 pb-1">
                            <StarRating :value="average" size="md" />
                            <p class="text-sm text-ink-muted">
                                {{ summary.count }}
                                {{ summary.count === 1 ? 'review' : 'reviews' }}
                            </p>
                        </div>
                    </div>

                    <dl
                        class="flex flex-col gap-1.5"
                        aria-label="Rating breakdown"
                    >
                        <div
                            v-for="row in histogram"
                            :key="row.stars"
                            class="flex items-center gap-3 text-sm"
                        >
                            <dt class="w-14 shrink-0 text-ink-muted">
                                {{ row.stars }} star{{
                                    row.stars > 1 ? 's' : ''
                                }}
                            </dt>
                            <dd class="flex flex-1 items-center gap-3">
                                <span
                                    class="h-2 flex-1 overflow-hidden rounded-full bg-surface-sunken"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="block h-full rounded-full bg-clay-500"
                                        :style="{ width: `${row.percent}%` }"
                                    />
                                </span>
                                <span
                                    class="w-8 text-right text-ink-subtle tabular-nums"
                                >
                                    {{ row.count }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>

                <p v-else class="text-sm text-ink-muted">
                    No reviews yet. Customers who received this product can
                    share how it worked for them.
                </p>

                <div
                    class="flex flex-col gap-3 rounded-2xl bg-surface-sunken p-5 text-sm"
                >
                    <template v-if="state.state === 'eligible'">
                        <p class="text-ink-muted">
                            You bought this. How did it work for you?
                        </p>
                        <Button
                            v-if="!isWriting"
                            class="self-start"
                            @click="startWriting"
                        >
                            Write a review
                        </Button>
                    </template>
                    <template
                        v-else-if="state.state === 'reviewed' && state.review"
                    >
                        <p class="font-medium text-ink">
                            You reviewed this product
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <StarRating :value="state.review.rating" />
                            <Badge
                                :tone="
                                    state.review.status === 'approved'
                                        ? 'success'
                                        : state.review.status === 'pending'
                                          ? 'warning'
                                          : 'neutral'
                                "
                            >
                                {{ state.review.status_label }}
                            </Badge>
                        </div>
                    </template>
                    <template v-else-if="state.state === 'guest'">
                        <p class="text-ink-muted">
                            Bought this?
                            <Link
                                :href="login.url()"
                                class="font-medium text-rose-800 underline-offset-4 hover:underline"
                                >Sign in</Link
                            >
                            to review it once it has arrived.
                        </p>
                    </template>
                    <p v-else class="text-ink-muted">
                        Only customers who received this product can review it,
                        so every review is a verified purchase.
                    </p>
                </div>
            </div>
            <div
                v-else
                class="flex flex-col gap-4 lg:col-span-4"
                role="status"
                aria-label="Loading rating summary"
            >
                <Skeleton class="h-12 w-24" />
                <Skeleton v-for="row in 5" :key="row" class="h-2 w-full" />
                <Skeleton class="mt-2 h-24 w-full" rounded="2xl" />
            </div>

            <!-- Form and list -->
            <div class="flex flex-col gap-8 lg:col-span-8">
                <div
                    v-if="isWriting && state?.state === 'eligible'"
                    class="rounded-2xl border border-border bg-surface-raised p-6"
                >
                    <h3
                        ref="formHeading"
                        tabindex="-1"
                        class="mb-5 font-serif text-2xl text-ink outline-none"
                    >
                        Review {{ productName }}
                    </h3>
                    <ReviewForm
                        :product-slug="productSlug"
                        :product-name="productName"
                        @submitted="isWriting = false"
                        @cancel="isWriting = false"
                    />
                </div>

                <InfiniteScroll
                    v-if="reviews.data.length > 0"
                    data="reviews"
                    manual
                    preserve-url
                    as="ul"
                    class="flex flex-col divide-y divide-border"
                    aria-label="Reviews"
                >
                    <li
                        v-for="review in reviews.data"
                        :key="review.id"
                        :data-review-id="review.id"
                        class="flex flex-col gap-2 py-6 first:pt-0"
                    >
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1"
                        >
                            <StarRating :value="review.rating" />
                            <h3
                                v-if="review.title"
                                class="font-medium text-ink"
                            >
                                {{ review.title }}
                            </h3>
                        </div>
                        <p class="text-sm whitespace-pre-line text-ink-muted">
                            {{ review.body }}
                        </p>
                        <p
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-subtle"
                        >
                            <span class="font-medium text-ink">{{
                                review.author
                            }}</span>
                            <span
                                v-if="review.verified_purchase"
                                class="inline-flex items-center gap-1 text-success-700"
                            >
                                <BadgeCheckIcon
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                Verified purchase
                            </span>
                            <span v-if="review.variant_name">
                                {{ review.variant_name }}
                            </span>
                            <time
                                v-if="review.created_at"
                                :datetime="review.created_at"
                            >
                                {{ formatDate(review.created_at) }}
                            </time>
                        </p>
                    </li>

                    <template #next="{ loading, fetch, hasMore }">
                        <div v-if="hasMore" class="pt-6">
                            <Button
                                variant="outline"
                                :loading="loading"
                                @click="fetch"
                            >
                                {{
                                    loading
                                        ? 'Loading reviews'
                                        : 'Show more reviews'
                                }}
                            </Button>
                        </div>
                    </template>
                </InfiniteScroll>

                <div
                    v-else-if="!isWriting"
                    class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border p-10 text-center text-sm text-ink-muted"
                >
                    <MessageSquareTextIcon
                        class="size-6 text-ink-subtle"
                        aria-hidden="true"
                    />
                    Be the first to share your experience.
                </div>
            </div>
        </div>
    </section>
</template>
