<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { cn } from '@/lib/utils';
import { index as productsIndex } from '@/routes/products';
import type { SharedProps } from '@/types/storefront';

/**
 * The title of a listing page beside links to the other departments. A department's own
 * page leads the row in full ink, so the title and the menu read as one line.
 */
const props = defineProps<{
    title: string;
    headingId: string;
    description?: string;
    /** The page's own address, left out of the links because the title already stands for it. */
    currentUrl: string;
    /** Set when the title is not one of the links (a subcategory, a search): it gets its own line. */
    standalone?: boolean;
}>();

const page = usePage<SharedProps>();

const links = computed(() =>
    [
        { name: 'All products', url: productsIndex.url() },
        ...(page.props.navigation ?? []).map((department) => ({
            name: department.name,
            url: categoryShow.url(department.slug),
        })),
    ].filter((link) => props.standalone || link.url !== props.currentUrl),
);
</script>

<template>
    <header class="flex flex-col gap-4">
        <div
            :class="
                cn(
                    'flex',
                    standalone
                        ? 'flex-col gap-3'
                        : '-mx-5 scrollbar-none items-baseline gap-x-5 overflow-x-auto px-5 py-1 sm:-mx-8 sm:px-8 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0',
                )
            "
        >
            <h1
                :id="headingId"
                :class="
                    cn(
                        'font-serif text-4xl tracking-tight text-ink',
                        standalone
                            ? 'text-balance wrap-anywhere lg:text-5xl'
                            : 'shrink-0 whitespace-nowrap lg:text-2xl xl:text-3xl 2xl:text-4xl',
                    )
                "
            >
                {{ title }}
            </h1>
            <nav
                aria-label="Departments"
                :class="
                    cn(
                        'flex font-serif tracking-tight whitespace-nowrap',
                        standalone
                            ? '-mx-5 scrollbar-none gap-x-5 overflow-x-auto px-5 py-1 text-xl sm:-mx-8 sm:px-8 lg:mx-0 lg:flex-wrap lg:gap-x-6 lg:overflow-visible lg:px-0'
                            : 'gap-x-5 text-4xl lg:contents lg:text-2xl xl:text-3xl 2xl:text-4xl',
                    )
                "
            >
                <Link
                    v-for="link in links"
                    :key="link.url"
                    :href="link.url"
                    prefetch
                    class="text-ink-muted transition-colors hover:text-ink"
                >
                    {{ link.name }}
                </Link>
            </nav>
        </div>
        <p
            v-if="description"
            class="max-w-prose text-base text-pretty text-ink-muted"
        >
            {{ description }}
        </p>
    </header>
</template>
