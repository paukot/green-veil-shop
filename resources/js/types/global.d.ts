import type { Directive } from 'vue';
import type { SharedProps } from '@/types/storefront';

declare global {
    /** The `VITE_*` values this app reads; the rest of `import.meta` comes from vite/client. */
    interface ImportMetaEnv {
        readonly VITE_APP_NAME?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }
}
