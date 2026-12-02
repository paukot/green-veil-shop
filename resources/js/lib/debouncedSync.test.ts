import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { createDebouncedSync } from '@/lib/debouncedSync';

/** A request the test resolves by hand, to control what is in flight when. */
function deferred<T>() {
    let resolve!: (value: T) => void;
    let reject!: (error: unknown) => void;
    const promise = new Promise<T>((res, rej) => {
        resolve = res;
        reject = rej;
    });

    return { promise, resolve, reject };
}

/**
 * A syncer whose "server" answers with whatever the test passes to `respond`, and which
 * records every request body (the local state at the moment the request left).
 */
function createHarness() {
    let localState: number[] = [];
    const sent: number[][] = [];
    const applied: number[][] = [];
    const pending: ReturnType<typeof deferred<number[]>>[] = [];
    const errors: unknown[] = [];

    const syncer = createDebouncedSync<number[]>({
        delayMs: 500,
        send: () => {
            sent.push([...localState]);
            const request = deferred<number[]>();
            pending.push(request);

            return request.promise;
        },
        apply: (response) => {
            applied.push(response);
            localState = response;
        },
        onError: (error) => errors.push(error),
    });

    return {
        syncer,
        sent,
        applied,
        errors,
        get state() {
            return localState;
        },
        change(next: number[]) {
            localState = next;
            syncer.markChanged();
        },
        /** Answer the oldest unanswered request and let its handlers run. */
        async respond(body: number[]) {
            pending.shift()!.resolve(body);
            await vi.advanceTimersByTimeAsync(0);
        },
        async fail(error: unknown) {
            pending.shift()!.reject(error);
            await vi.advanceTimersByTimeAsync(0);
        },
    };
}

describe('createDebouncedSync', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        // The syncer only runs in a browser; Node has no `window`.
        vi.stubGlobal('window', {});
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('sends one request for a burst of changes, carrying the last state', async () => {
        const cart = createHarness();

        cart.change([1]);
        await vi.advanceTimersByTimeAsync(200);
        cart.change([1, 2]);
        await vi.advanceTimersByTimeAsync(200);
        cart.change([1, 2, 3]);
        await vi.advanceTimersByTimeAsync(499);

        expect(cart.sent).toEqual([]);

        await vi.advanceTimersByTimeAsync(1);

        expect(cart.sent).toEqual([[1, 2, 3]]);
    });

    it('never lets a slow response overwrite a change made while it was in flight', async () => {
        const cart = createHarness();

        cart.change([1]);
        await vi.advanceTimersByTimeAsync(500);
        expect(cart.sent).toEqual([[1]]);

        // The shopper adds another item before the server answers the first request.
        cart.change([1, 2]);
        await cart.respond([1]);

        expect(cart.applied).toEqual([]);
        expect(cart.state).toEqual([1, 2]);

        // The change that arrived mid-flight already scheduled the sync that carries it.
        await vi.advanceTimersByTimeAsync(500);
        expect(cart.sent).toEqual([[1], [1, 2]]);

        await cart.respond([1, 2]);
        expect(cart.applied).toEqual([[1, 2]]);
    });

    it('applies what the server corrected when nothing changed meanwhile', async () => {
        const cart = createHarness();

        cart.change([1, 99]);
        await vi.advanceTimersByTimeAsync(500);
        // Product 99 went out of stock: the server drops it.
        await cart.respond([1]);

        expect(cart.state).toEqual([1]);
    });

    it('runs one request at a time, so responses cannot arrive out of order', async () => {
        const cart = createHarness();

        cart.change([1]);
        await vi.advanceTimersByTimeAsync(500);
        cart.change([1, 2]);
        await vi.advanceTimersByTimeAsync(500);

        // The second sync waits for the first request to finish before it is sent.
        expect(cart.sent).toEqual([[1]]);

        await cart.respond([1]);
        expect(cart.sent).toEqual([[1], [1, 2]]);
    });

    it('sends a pending change straight away on flush and returns the answer', async () => {
        const cart = createHarness();

        cart.change([4]);
        const flushed = cart.syncer.flush();
        await vi.advanceTimersByTimeAsync(0);

        expect(cart.sent).toEqual([[4]]);

        await cart.respond([4]);
        await expect(flushed).resolves.toEqual([4]);

        // The debounced timer was cancelled: no second request follows.
        await vi.advanceTimersByTimeAsync(1000);
        expect(cart.sent).toHaveLength(1);
    });

    it('waits for the request in flight before flushing, then sends what it missed', async () => {
        const cart = createHarness();

        cart.change([1]);
        await vi.advanceTimersByTimeAsync(500);
        cart.change([1, 2]);

        // Checkout flushes while the first request is still out.
        const flushed = cart.syncer.flush();
        await cart.respond([1]);
        expect(cart.sent).toEqual([[1], [1, 2]]);

        await cart.respond([1, 2]);
        await expect(flushed).resolves.toEqual([1, 2]);
    });

    it('answers a flush from the last response when the server already has everything', async () => {
        const cart = createHarness();

        cart.change([7]);
        await vi.advanceTimersByTimeAsync(500);
        await cart.respond([7]);

        await expect(cart.syncer.flush()).resolves.toEqual([7]);
        expect(cart.sent).toHaveLength(1);
    });

    it('reports a failed request and keeps the local state', async () => {
        const cart = createHarness();
        const failure = new Error('Network down');

        cart.change([3]);
        await vi.advanceTimersByTimeAsync(500);
        await cart.fail(failure);

        expect(cart.errors).toEqual([failure]);
        expect(cart.state).toEqual([3]);
        expect(cart.syncer.isSyncing.value).toBe(false);
    });

    it('does nothing during server-side rendering', async () => {
        vi.stubGlobal('window', undefined);
        const cart = createHarness();

        cart.change([1]);
        await vi.advanceTimersByTimeAsync(500);

        await expect(cart.syncer.flush()).resolves.toBeNull();
        expect(cart.sent).toEqual([]);
    });
});
