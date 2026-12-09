<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types/storefront';
import { CheckIcon, InfoIcon, TriangleAlertIcon, XIcon } from '@lucide/vue';
import { cn } from '@/lib/utils';

defineOptions({
    inheritAttrs: false,
});

const page = usePage<SharedProps>();

const showToast = ref(false);
const toastMessage = ref('');
const toastType = ref<'success' | 'info' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | null = null;

/**
 * What screen readers hear. These regions are always in the page: a live region added at the
 * same moment as its text is often not announced, so the visible toast (which comes and goes)
 * carries no role of its own.
 */
const politeAnnouncement = ref('');
const assertiveAnnouncement = ref('');

const DURATION_MS = { success: 4000, info: 4000, error: 5000 } as const;

async function show(type: 'success' | 'info' | 'error', message: string) {
    if (timer) {
        clearTimeout(timer);
    }

    toastType.value = type;
    toastMessage.value = message;
    showToast.value = true;
    timer = setTimeout(() => {
        showToast.value = false;
    }, DURATION_MS[type]);

    // Clear first, so the same message flashed twice in a row is announced twice.
    politeAnnouncement.value = '';
    assertiveAnnouncement.value = '';
    await nextTick();

    if (type === 'error') {
        assertiveAnnouncement.value = `Error: ${message}`;
    } else {
        politeAnnouncement.value = message;
    }
}

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            void show('success', flash.success);
        } else if (flash?.info) {
            void show('info', flash.info);
        } else if (flash?.error) {
            void show('error', flash.error);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div
        class="sr-only"
        role="status"
        aria-label="Notifications"
        aria-live="polite"
        aria-atomic="true"
    >
        {{ politeAnnouncement }}
    </div>
    <div
        class="sr-only"
        role="alert"
        aria-label="Error notifications"
        aria-live="assertive"
        aria-atomic="true"
    >
        {{ assertiveAnnouncement }}
    </div>

    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-200 ease-in"
        leave-to-class="opacity-0"
    >
        <div
            v-if="showToast"
            role="group"
            aria-label="Notification"
            v-bind="$attrs"
            :class="
                cn(
                    'pointer-events-auto fixed inset-x-4 bottom-4 z-50 flex items-center gap-3 rounded-2xl p-4 shadow-xl sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-96',
                    toastType === 'error'
                        ? 'bg-danger-700 text-white'
                        : 'bg-rose-950 text-cream-50',
                )
            "
        >
            <span
                :class="
                    cn(
                        'flex size-8 shrink-0 items-center justify-center rounded-full',
                        toastType === 'error'
                            ? 'bg-danger-800 text-danger-100'
                            : 'bg-rose-800 text-rose-200',
                    )
                "
            >
                <CheckIcon
                    v-if="toastType === 'success'"
                    class="size-4"
                    aria-hidden="true"
                />
                <InfoIcon
                    v-else-if="toastType === 'info'"
                    class="size-4"
                    aria-hidden="true"
                />
                <TriangleAlertIcon v-else class="size-4" aria-hidden="true" />
            </span>
            <p class="flex-1 text-sm" aria-hidden="true">
                {{ toastMessage }}
            </p>
            <button
                type="button"
                @click="showToast = false"
                class="flex size-8 shrink-0 items-center justify-center rounded-full text-cream-200 transition-colors hover:bg-white/10 hover:text-white"
                aria-label="Dismiss notification"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </button>
        </div>
    </Transition>
</template>
