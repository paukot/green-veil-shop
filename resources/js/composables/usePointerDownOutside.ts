import { onBeforeUnmount, onMounted } from 'vue';
import type { Ref } from 'vue';

/**
 * Calls `handler` when a pointer goes down outside `container`. Pointerdown, not click: a
 * click that mounts the component is still bubbling while `onMounted` runs, and a click
 * listener would treat it as an outside click and close what just opened.
 */
export function usePointerDownOutside(
    container: Ref<HTMLElement | null>,
    handler: () => void,
): void {
    function onPointerDown(event: PointerEvent): void {
        if (
            container.value &&
            !container.value.contains(event.target as Node)
        ) {
            handler();
        }
    }

    onMounted(() => document.addEventListener('pointerdown', onPointerDown));
    onBeforeUnmount(() =>
        document.removeEventListener('pointerdown', onPointerDown),
    );
}
