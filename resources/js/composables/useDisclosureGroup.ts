import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { usePointerDownOutside } from '@/composables/usePointerDownOutside';

/**
 * A set of disclosure panels where at most one is open, such as the header's department
 * menus and account menu. Each panel is toggled by a button that carries `aria-expanded`;
 * Escape closes the open panel and puts focus back on its button, and a click outside the
 * container or moving to another page closes it.
 *
 * Panels that CSS also opens on hover stay open under a resting pointer, so Escape sets
 * `isHoverDismissed`; bind `allowHover` to `pointerenter` to lift it on the next visit.
 */
export function useDisclosureGroup(container: Ref<HTMLElement | null>) {
    const openKey = ref<string | null>(null);
    const isHoverDismissed = ref(false);
    let trigger: HTMLElement | null = null;

    function isOpen(key: string): boolean {
        return openKey.value === key;
    }

    function close(restoreFocus = false): void {
        if (openKey.value === null) {
            return;
        }

        openKey.value = null;

        if (restoreFocus) {
            trigger?.focus();
        }

        trigger = null;
    }

    function toggle(key: string, event: Event): void {
        if (openKey.value === key) {
            close();
            return;
        }

        openKey.value = key;
        trigger =
            event.currentTarget instanceof HTMLElement
                ? event.currentTarget
                : null;
    }

    function onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            isHoverDismissed.value = true;
            close(true);
        }
    }

    function allowHover(): void {
        isHoverDismissed.value = false;
    }

    usePointerDownOutside(container, () => close());

    // The URL, not router events: partial reloads (lazy sections, prefetches) must not
    // close a menu the shopper is using.
    const page = usePage();
    watch(
        () => page.url,
        () => close(),
    );

    onMounted(() => {
        document.addEventListener('keydown', onKeydown);
    });

    onBeforeUnmount(() => {
        document.removeEventListener('keydown', onKeydown);
    });

    return { openKey, isOpen, toggle, close, isHoverDismissed, allowHover };
}
