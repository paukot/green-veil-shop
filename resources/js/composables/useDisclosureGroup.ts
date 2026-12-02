import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * A set of disclosure panels where at most one is open, such as the header's department
 * menus and account menu. Each panel is toggled by a button that carries `aria-expanded`;
 * Escape closes the open panel and puts focus back on its button, and a click outside the
 * container or moving to another page closes it.
 */
export function useDisclosureGroup(container: Ref<HTMLElement | null>) {
    const openKey = ref<string | null>(null);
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
        if (event.key === 'Escape' && openKey.value !== null) {
            close(true);
        }
    }

    function onPointerDown(event: PointerEvent): void {
        if (
            openKey.value !== null &&
            container.value &&
            !container.value.contains(event.target as Node)
        ) {
            close();
        }
    }

    // The URL, not router events: partial reloads (lazy sections, prefetches) must not
    // close a menu the shopper is using.
    const page = usePage();
    watch(
        () => page.url,
        () => close(),
    );

    onMounted(() => {
        document.addEventListener('keydown', onKeydown);
        document.addEventListener('pointerdown', onPointerDown);
    });

    onBeforeUnmount(() => {
        document.removeEventListener('keydown', onKeydown);
        document.removeEventListener('pointerdown', onPointerDown);
    });

    return { openKey, isOpen, toggle, close };
}
