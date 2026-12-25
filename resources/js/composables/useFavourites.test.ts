import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { FavouriteSyncResponse } from '@/composables/useFavourites';

const postJson = vi.fn<(url: string, body: unknown) => Promise<unknown>>();

vi.mock('@/lib/api', () => ({ postJson }));
vi.mock('@/actions/App/Http/Controllers/FavouriteController', () => ({
    sync: { url: () => '/favourites/sync' },
}));

/** Just enough of `window` for local storage and the cross-tab listener. */
function stubBrowser(saved: Record<string, string> = {}) {
    const store = new Map(Object.entries(saved));

    vi.stubGlobal('window', {
        localStorage: {
            getItem: (key: string) => store.get(key) ?? null,
            setItem: (key: string, value: string) => store.set(key, value),
            removeItem: (key: string) => store.delete(key),
        },
        addEventListener: () => {},
    });

    return store;
}

/** The composable keeps module-level state, so every test loads a fresh copy. */
async function freshFavourites() {
    vi.resetModules();
    const { useFavourites } = await import('@/composables/useFavourites');

    return useFavourites();
}

function serverAnswers() {
    const requests: {
        body: unknown;
        resolve: (r: FavouriteSyncResponse) => void;
    }[] = [];

    // The real client serialises the body as the request leaves; copy it the same way, or
    // the recorded body would follow later edits of the reactive array it points to.
    postJson.mockImplementation(
        (_url, body) =>
            new Promise((resolve) =>
                requests.push({
                    body: JSON.parse(JSON.stringify(body)) as unknown,
                    resolve,
                }),
            ),
    );

    return requests;
}

describe('useFavourites', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        postJson.mockReset();
    });

    it('keeps a product hearted while an older sync is still out', async () => {
        const store = stubBrowser();
        const requests = serverAnswers();
        const favourites = await freshFavourites();
        favourites.initFromServer([]);

        favourites.toggle(1);
        await vi.advanceTimersByTimeAsync(500);
        favourites.toggle(2);

        // The answer to the first request only knows about product 1.
        requests[0]!.resolve({ favourites: [1], count: 1 });
        await vi.advanceTimersByTimeAsync(0);

        expect(favourites.productIds.value).toEqual([1, 2]);
        expect(JSON.parse(store.get('green_veil_favourites_v1')!)).toEqual([
            1, 2,
        ]);

        await vi.advanceTimersByTimeAsync(500);
        expect(requests.map((r) => r.body)).toEqual([
            { product_ids: [1] },
            { product_ids: [1, 2] },
        ]);
    });

    it('sends a product saved a moment ago straight away on flush', async () => {
        stubBrowser();
        const requests = serverAnswers();
        const favourites = await freshFavourites();
        favourites.initFromServer([]);

        favourites.toggle(7);
        const flushed = favourites.flushSync();
        await vi.advanceTimersByTimeAsync(0);

        expect(requests.map((r) => r.body)).toEqual([{ product_ids: [7] }]);
        requests[0]!.resolve({ favourites: [7], count: 1 });
        await expect(flushed).resolves.toEqual({ favourites: [7], count: 1 });
    });

    it('drops favourites the server no longer sells', async () => {
        stubBrowser();
        const requests = serverAnswers();
        const favourites = await freshFavourites();
        favourites.initFromServer([]);

        favourites.toggle(5);
        favourites.toggle(6);
        await vi.advanceTimersByTimeAsync(500);
        requests[0]!.resolve({ favourites: [5], count: 1 });
        await vi.advanceTimersByTimeAsync(0);

        expect(favourites.productIds.value).toEqual([5]);
    });

    it('shows the server count on badges until this browser has loaded its own', async () => {
        stubBrowser({ green_veil_favourites_v1: '[3,4,5]' });
        serverAnswers();
        const favourites = await freshFavourites();

        expect(favourites.badgeCount(2)).toBe(2);

        favourites.initFromServer([3, 4]);

        expect(favourites.badgeCount(2)).toBe(3);
    });

    it('ignores corrupt or foreign values in local storage', async () => {
        stubBrowser({ green_veil_favourites_v1: '[1,"2",-3,"x",null,4.5]' });
        serverAnswers();
        const favourites = await freshFavourites();

        favourites.initFromServer([]);

        expect(favourites.productIds.value).toEqual([1, 2]);
    });
});
