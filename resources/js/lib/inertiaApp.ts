import type { Page } from '@inertiajs/core';
import type { App } from 'vue';
import AccountLayout from '@/layouts/AccountLayout.vue';
import StorefrontLayout from '@/layouts/StorefrontLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Green Veil';

/**
 * Account pages nest the account sidebar inside the storefront shell. Both are persistent
 * layouts, so moving between the shop and the account keeps the header, the drawers and
 * their state mounted instead of rebuilding them on every visit. The wishlist is a shop
 * page for guests and an account page once signed in.
 */
function layoutFor(name: string, page: Page) {
    const isSignedIn = Boolean(
        (page.props.auth as { user?: unknown } | undefined)?.user,
    );

    if (
        name.startsWith('Account/') ||
        (name === 'Favourites/Index' && isSignedIn)
    ) {
        return [StorefrontLayout, AccountLayout];
    }

    return StorefrontLayout;
}

/**
 * Options shared by the browser entry (`app.ts`) and the server renderer (`ssr.ts`), so both
 * build the same app and the server's markup hydrates without mismatches.
 */
export const inertiaAppOptions = {
    title: (title: string) => (title ? `${title} · ${appName}` : appName),
    layout: layoutFor,
    withApp: (app: App) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#b24462',
    },
};
