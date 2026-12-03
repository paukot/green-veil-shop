import { onScopeDispose, readonly, ref } from 'vue';

/**
 * A flag that switches on and turns itself off again after `ms`, for short-lived
 * confirmations like "Added" or "Link copied". Triggering it again restarts the
 * countdown, and the pending timeout is cleared when the owning component unmounts.
 */
export function useTimedFlag(ms: number) {
    const isOn = ref(false);
    let timer: ReturnType<typeof setTimeout> | null = null;

    function clear(): void {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function trigger(): void {
        clear();
        isOn.value = true;
        timer = setTimeout(() => {
            isOn.value = false;
            timer = null;
        }, ms);
    }

    /** Switch it off early, e.g. when the shopper dismisses the message. */
    function reset(): void {
        clear();
        isOn.value = false;
    }

    onScopeDispose(clear);

    return { isOn: readonly(isOn), trigger, reset };
}
