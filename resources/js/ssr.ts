import { createInertiaApp } from '@inertiajs/vue3';
import { inertiaAppOptions } from '@/lib/inertiaApp';

// The Inertia Vite plugin wraps this call with the SSR server bootstrap at build time.
void createInertiaApp({
    ...inertiaAppOptions,
});
