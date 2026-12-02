import { inject, provide } from 'vue';
import type { InjectionKey } from 'vue';

const ERRORS_SUMMARISED: InjectionKey<boolean> = Symbol('errorsSummarised');

/**
 * Called by a form that shows a FormErrorSummary: its fields then stop announcing their own
 * errors, so a screen reader hears one summary instead of every message at once.
 */
export function provideErrorSummary(): void {
    provide(ERRORS_SUMMARISED, true);
}

/** Whether an enclosing form announces its errors in a summary. */
export function useErrorsSummarised(): boolean {
    return inject(ERRORS_SUMMARISED, false);
}
