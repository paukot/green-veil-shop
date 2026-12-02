<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, useId, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Chip from '@/components/ui/Chip.vue';
import SearchAutocompleteSkeleton from '@/components/storefront/skeletons/SearchAutocompleteSkeleton.vue';
import { useRecentSearches } from '@/composables/useRecentSearches';
import { useSearchSuggestions } from '@/composables/useSearchSuggestions';
import { fieldStateClasses, fieldSurfaceClasses } from '@/lib/fieldStyles';
import { cn, resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';
import { index as productsIndex } from '@/routes/products';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import type { ProductCardData } from '@/types/storefront';
import {
    ArrowRightIcon,
    ClockIcon,
    LoaderCircleIcon,
    SearchIcon,
    XIcon,
} from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        placeholder?: string;
        autofocus?: boolean;
    }>(),
    {
        placeholder: 'Search skincare, makeup, concerns…',
        autofocus: false,
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

/** One row the arrow keys can land on, whichever group it is shown in. */
type SearchOption =
    | { kind: 'recent'; index: number; term: string }
    | {
          kind: 'category';
          index: number;
          category: { id: number; slug: string; name: string };
      }
    | { kind: 'product'; index: number; product: ProductCardData };

const query = ref('');
const isOpen = ref(false);
const searchContainer = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);
const listboxId = useId();
const activeIndex = ref(-1);

const { suggestions, isLoading, minLength } = useSearchSuggestions(query);
const {
    recentSearches,
    remember: rememberSearch,
    clear: clearRecentSearches,
} = useRecentSearches();

const hasQuery = computed(() => query.value.trim().length >= minLength);
const showRecent = computed(
    () => !hasQuery.value && recentSearches.value.length > 0,
);
const showDropdown = computed(
    () => isOpen.value && (hasQuery.value || showRecent.value),
);

/** Recent searches, then collections, then products: the order they appear on screen. */
const options = computed<SearchOption[]>(() => {
    const list: SearchOption[] = [];

    if (showRecent.value) {
        for (const term of recentSearches.value) {
            list.push({ kind: 'recent', index: list.length, term });
        }
    }

    if (hasQuery.value && !isLoading.value) {
        for (const category of suggestions.value.categories) {
            list.push({ kind: 'category', index: list.length, category });
        }
        for (const product of suggestions.value.products) {
            list.push({ kind: 'product', index: list.length, product });
        }
    }

    return list;
});

function optionsOfKind<K extends SearchOption['kind']>(kind: K) {
    return computed(() =>
        options.value.filter(
            (option): option is Extract<SearchOption, { kind: K }> =>
                option.kind === kind,
        ),
    );
}

const recentOptions = optionsOfKind('recent');
const categoryOptions = optionsOfKind('category');
const productOptions = optionsOfKind('product');

watch(options, () => {
    activeIndex.value = -1;
});

function optionId(index: number): string {
    return `${listboxId}-${index}`;
}

const activeOptionId = computed(() =>
    activeIndex.value >= 0 ? optionId(activeIndex.value) : undefined,
);

onMounted(() => {
    if (props.autofocus) {
        inputRef.value?.focus();
    }

    // pointerdown, not click: the header's "Search" click that mounts this component is
    // still bubbling while onMounted runs, and a click listener would treat it as an
    // outside click and close the dropdown the moment it opens.
    document.addEventListener('pointerdown', handleOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('pointerdown', handleOutsideClick);
});

function handleOutsideClick(event: PointerEvent) {
    if (
        searchContainer.value &&
        !searchContainer.value.contains(event.target as Node)
    ) {
        isOpen.value = false;
    }
}

watch(query, () => {
    // Typing always reopens the suggestions, even if they were dismissed earlier.
    isOpen.value = true;
});

function leave(): void {
    isOpen.value = false;
    emit('close');
}

function submitFullSearch(termToSearch?: string) {
    const term = (termToSearch ?? query.value).trim();
    if (!term) return;

    rememberSearch(term);
    leave();

    router.get(
        productsIndex.url(),
        { q: term },
        { preserveState: false, preserveScroll: false },
    );
}

function choose(option: SearchOption): void {
    switch (option.kind) {
        case 'recent':
            submitFullSearch(option.term);
            return;
        case 'category':
            rememberSearch(option.category.name);
            leave();
            router.visit(categoryShow.url(option.category.slug));
            return;
        case 'product':
            rememberSearch(option.product.name);
            leave();
            router.visit(productShow.url(option.product.slug));
    }
}

function handleKeydown(event: KeyboardEvent) {
    const count = options.value.length;

    if (event.key === 'Escape') {
        event.preventDefault();
        leave();
    } else if (event.key === 'ArrowDown' && count > 0) {
        event.preventDefault();
        isOpen.value = true;
        activeIndex.value = (activeIndex.value + 1) % count;
    } else if (event.key === 'ArrowUp' && count > 0) {
        event.preventDefault();
        activeIndex.value =
            activeIndex.value <= 0 ? count - 1 : activeIndex.value - 1;
    }
}

function onEnter() {
    const option = options.value[activeIndex.value];

    if (option && showDropdown.value) {
        choose(option);
    } else {
        submitFullSearch();
    }
}
</script>

<template>
    <div
        ref="searchContainer"
        role="search"
        aria-label="Product search"
        class="relative w-full"
        @keydown="handleKeydown"
    >
        <div class="relative">
            <span
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-subtle"
            >
                <SearchIcon
                    v-if="!isLoading"
                    class="size-4"
                    aria-hidden="true"
                />
                <LoaderCircleIcon
                    v-else
                    class="size-4 animate-spin"
                    aria-hidden="true"
                />
            </span>

            <input
                ref="inputRef"
                v-model="query"
                type="text"
                role="combobox"
                :aria-expanded="showDropdown"
                :aria-controls="listboxId"
                :aria-activedescendant="activeOptionId"
                aria-autocomplete="list"
                aria-label="Search products"
                :aria-busy="isLoading || undefined"
                :placeholder="placeholder"
                @focus="isOpen = true"
                @keydown.enter.prevent="onEnter"
                :class="
                    cn(
                        fieldSurfaceClasses,
                        fieldStateClasses(false),
                        'h-12 rounded-full pr-12 pl-12 text-base sm:text-sm',
                    )
                "
            />

            <button
                v-if="query"
                type="button"
                @click="query = ''"
                class="absolute inset-y-0 right-2 my-auto flex size-8 items-center justify-center rounded-full text-ink-subtle transition-colors hover:bg-surface-sunken hover:text-ink"
                aria-label="Clear search"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </button>
        </div>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-if="showDropdown"
                class="absolute top-full z-50 mt-2 w-full overflow-hidden rounded-2xl border border-border bg-surface-raised shadow-lg"
            >
                <div
                    v-if="showRecent"
                    class="flex items-center justify-between gap-4 px-4 pt-4"
                >
                    <p
                        :id="`${listboxId}-recent`"
                        class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                    >
                        Recent searches
                    </p>
                    <button
                        type="button"
                        aria-label="Clear recent searches"
                        @click="clearRecentSearches"
                        class="text-xs font-medium text-rose-700 hover:underline"
                    >
                        Clear
                    </button>
                </div>

                <SearchAutocompleteSkeleton v-if="isLoading && hasQuery" />

                <!--
                    One listbox for every group, so the arrow keys move through recent searches,
                    collections and products in the order they are shown.
                -->
                <div
                    v-else
                    :id="listboxId"
                    role="listbox"
                    aria-label="Search suggestions"
                    class="flex max-h-[70vh] flex-col overflow-y-auto"
                >
                    <div
                        v-if="recentOptions.length > 0"
                        role="group"
                        :aria-labelledby="`${listboxId}-recent`"
                        class="flex flex-wrap gap-2 p-4"
                    >
                        <div
                            v-for="option in recentOptions"
                            :id="optionId(option.index)"
                            :key="`recent-${option.index}`"
                            role="option"
                            :aria-selected="option.index === activeIndex"
                            class="cursor-pointer"
                            @click="choose(option)"
                            @mouseenter="activeIndex = option.index"
                        >
                            <Chip
                                static
                                :selected="option.index === activeIndex"
                            >
                                <ClockIcon class="size-3" aria-hidden="true" />
                                {{ option.term }}
                            </Chip>
                        </div>
                    </div>

                    <div
                        v-if="categoryOptions.length > 0"
                        role="group"
                        :aria-labelledby="`${listboxId}-collections`"
                        class="flex flex-col gap-3 border-b border-border p-4"
                    >
                        <p
                            :id="`${listboxId}-collections`"
                            class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                        >
                            Collections
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <div
                                v-for="option in categoryOptions"
                                :id="optionId(option.index)"
                                :key="`category-${option.index}`"
                                role="option"
                                :aria-selected="option.index === activeIndex"
                                class="cursor-pointer"
                                @click="choose(option)"
                                @mouseenter="activeIndex = option.index"
                            >
                                <Chip
                                    static
                                    :selected="option.index === activeIndex"
                                >
                                    {{ option.category.name }}
                                </Chip>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="productOptions.length > 0"
                        role="group"
                        :aria-labelledby="`${listboxId}-products`"
                        class="flex flex-col pb-2"
                    >
                        <p
                            :id="`${listboxId}-products`"
                            class="px-4 pt-4 pb-2 text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                        >
                            Products
                        </p>
                        <template
                            v-for="option in productOptions"
                            :key="`product-${option.index}`"
                        >
                            <div
                                :id="optionId(option.index)"
                                role="option"
                                :aria-selected="option.index === activeIndex"
                                :class="
                                    cn(
                                        'flex h-16 w-full cursor-pointer items-center gap-4 px-4 text-left transition-colors',
                                        option.index === activeIndex
                                            ? 'bg-surface-sunken'
                                            : 'hover:bg-surface-sunken',
                                    )
                                "
                                @click="choose(option)"
                                @mouseenter="activeIndex = option.index"
                            >
                                <div
                                    class="size-12 shrink-0 overflow-hidden rounded-lg bg-surface-sunken"
                                >
                                    <img
                                        v-if="option.product.main_image"
                                        :src="
                                            resolveStorageUrl(
                                                option.product.main_image,
                                            )
                                        "
                                        alt=""
                                        class="size-full object-cover"
                                        loading="lazy"
                                        @error="showPlaceholderOnError"
                                    />
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col gap-1">
                                    <p
                                        class="truncate text-sm font-medium text-ink"
                                    >
                                        {{ option.product.name }}
                                    </p>
                                    <p
                                        class="flex items-center gap-2 text-xs text-ink-subtle"
                                    >
                                        <span class="font-semibold text-ink">
                                            <template
                                                v-if="option.product.price"
                                            >
                                                <span
                                                    v-if="
                                                        option.product
                                                            .has_price_range
                                                    "
                                                    class="font-normal"
                                                    >from</span
                                                >
                                                {{
                                                    option.product.price
                                                        .formatted
                                                }}
                                            </template>
                                        </span>
                                        <span
                                            v-if="option.product.category"
                                            class="truncate"
                                        >
                                            {{ option.product.category.name }}
                                        </span>
                                        <span
                                            v-if="!option.product.is_in_stock"
                                            class="text-warning-700"
                                        >
                                            Out of stock
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div
                    v-if="
                        hasQuery &&
                        !isLoading &&
                        suggestions.products.length === 0 &&
                        suggestions.categories.length === 0
                    "
                    role="status"
                    class="flex flex-col gap-2 p-8 text-center"
                >
                    <p class="text-sm font-medium text-ink">
                        No results for “{{ query }}”
                    </p>
                    <p class="text-xs text-ink-subtle">
                        Try <em>cleanser</em>, <em>serum</em> or
                        <em>lipstick</em>.
                    </p>
                </div>

                <div
                    v-if="hasQuery && suggestions.total_matches > 0"
                    class="border-t border-border p-2"
                >
                    <button
                        type="button"
                        @click="submitFullSearch()"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-lg text-sm font-medium text-rose-800 transition-colors hover:bg-surface-sunken"
                    >
                        View all {{ suggestions.total_matches }} results
                        <ArrowRightIcon class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </Transition>
    </div>
</template>
