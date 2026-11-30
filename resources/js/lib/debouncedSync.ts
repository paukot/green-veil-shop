import { ref } from 'vue';
import type { Ref } from 'vue';

export type DebouncedSync<TResponse> = {
    /** True while a request is in flight. */
    isSyncing: Ref<boolean>;
    /** Record a local change and schedule a sync that will carry it. */
    markChanged: () => void;
    /** Schedule a sync without recording a change (e.g. to push restored local state). */
    schedule: () => void;
    /** Send any pending change now and resolve once the server has the latest local state. */
    flush: () => Promise<TResponse | null>;
};

/**
 * Debounced "push local state to the server" loop, shared by the cart and favourites.
 *
 * Every local change bumps a revision. A response is applied only when no local change
 * happened while its request was in flight, so a slow response can never overwrite a newer
 * edit: the change that bumped the revision has already scheduled the sync that carries it.
 * Requests run one at a time, so responses cannot arrive out of order.
 */
export function createDebouncedSync<TResponse>(options: {
    delayMs: number;
    send: () => Promise<TResponse>;
    apply: (response: TResponse) => void;
    onError?: (error: unknown) => void;
}): DebouncedSync<TResponse> {
    const isSyncing = ref(false);

    let revision = 0;
    let syncedRevision = -1;
    let lastResponse: TResponse | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;
    let inFlight: Promise<TResponse | null> | null = null;

    async function run(): Promise<TResponse | null> {
        const revisionAtStart = revision;
        isSyncing.value = true;

        try {
            const response = await options.send();

            if (revision === revisionAtStart) {
                options.apply(response);
                syncedRevision = revisionAtStart;
                lastResponse = response;
            }

            return response;
        } catch (error: unknown) {
            options.onError?.(error);

            return null;
        } finally {
            isSyncing.value = false;
        }
    }

    function start(): Promise<TResponse | null> {
        if (typeof window === 'undefined') {
            return Promise.resolve(null);
        }

        const previous = inFlight ?? Promise.resolve(null);
        const current = previous.then(() => run());
        inFlight = current;

        void current.finally(() => {
            if (inFlight === current) {
                inFlight = null;
            }
        });

        return current;
    }

    function schedule(): void {
        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            timer = null;
            void start();
        }, options.delayMs);
    }

    function markChanged(): void {
        revision++;
        schedule();
    }

    async function flush(): Promise<TResponse | null> {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }

        if (inFlight) {
            await inFlight;
        }

        if (syncedRevision === revision && lastResponse !== null) {
            return lastResponse;
        }

        return start();
    }

    return { isSyncing, markChanged, schedule, flush };
}
