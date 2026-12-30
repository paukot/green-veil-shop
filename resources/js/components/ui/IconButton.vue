<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, useId } from 'vue';
import { cn } from '@/lib/utils';

interface Props {
    /** Accessible name; icon-only buttons have no visible text. */
    label: string;
    /** sm is 2rem, md is 3rem (the touch-target size). */
    size?: 'sm' | 'md';
    /** ghost for toolbars, outline on surfaces, solid for primary, overlay on images. */
    variant?: 'ghost' | 'outline' | 'solid' | 'overlay';
    type?: 'button' | 'submit';
    href?: string;
    disabled?: boolean;
    pressed?: boolean;
    /** Small count bubble, e.g. items in the bag. Hidden when empty or zero. */
    badge?: number | string | null;
    /** What the badge counts, e.g. "3 items"; exposed as the button's accessible description. */
    badgeLabel?: string | null;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    variant: 'ghost',
    type: 'button',
    disabled: false,
    pressed: undefined,
    badge: null,
    badgeLabel: null,
});

const variantClasses = {
    ghost: 'text-ink hover:bg-surface-elevated',
    outline:
        'border border-border-strong bg-surface-raised text-ink hover:border-ink',
    solid: 'bg-accent text-on-accent hover:bg-accent-hover',
    overlay:
        'bg-surface-raised/90 text-ink shadow-sm backdrop-blur hover:bg-surface-raised',
} as const;

const showBadge = computed(
    () => props.badge !== null && props.badge !== '' && props.badge !== 0,
);

const badgeDescriptionId = useId();
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href"
        :type="href ? undefined : type"
        :disabled="href ? undefined : disabled"
        :aria-label="label"
        :aria-pressed="pressed"
        :aria-describedby="showBadge ? badgeDescriptionId : undefined"
        :aria-disabled="href && disabled ? true : undefined"
        :tabindex="href && disabled ? -1 : undefined"
        :title="label"
        :class="
            cn(
                'relative inline-flex shrink-0 items-center justify-center rounded-lg transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                size === 'sm' ? 'size-8' : 'size-12',
                variantClasses[variant],
                props.class,
            )
        "
    >
        <slot />
        <span v-if="showBadge" :id="badgeDescriptionId" class="sr-only">
            {{ badgeLabel ?? badge }}
        </span>
        <span
            v-if="showBadge"
            class="absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-md bg-accent px-1 text-xs leading-4 font-semibold text-on-accent"
            aria-hidden="true"
        >
            {{ badge }}
        </span>
    </component>
</template>
