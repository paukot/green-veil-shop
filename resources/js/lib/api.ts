import { HttpResponseError } from '@inertiajs/core';
import type { Method } from '@inertiajs/core';
import { http } from '@inertiajs/vue3';

/**
 * JSON requests for the cart and favourites sync, which run outside any component (module
 * level, debounced), where the `useHttp` hook does not fit. They go through Inertia's own HTTP
 * client, so the XSRF header and any interceptors registered with `http` apply as they do to
 * page visits and `useHttp`.
 */

export class ApiError extends Error {
    constructor(
        message: string,
        public status: number,
        public data?: Record<string, unknown> | null,
    ) {
        super(message);
        this.name = 'ApiError';
    }
}

type ErrorBody = {
    message?: string;
    errors?: Record<string, string[] | undefined>;
};

function parseJson<T>(body: string): T | null {
    try {
        return body ? (JSON.parse(body) as T) : null;
    } catch {
        return null;
    }
}

/** The first validation message, else the server's message, else the status. */
function errorMessage(body: ErrorBody | null, status: number): string {
    const firstField = body?.errors ? Object.keys(body.errors)[0] : undefined;
    const firstError = firstField ? body?.errors?.[firstField]?.[0] : undefined;

    return (
        firstError || body?.message || `Request failed with status ${status}`
    );
}

async function requestJson<T>(
    method: Method,
    url: string,
    body?: unknown,
): Promise<T> {
    try {
        const response = await http.getClient().request({
            method,
            url,
            data: body,
            headers: { Accept: 'application/json' },
        });

        return parseJson<T>(response.data) as T;
    } catch (error) {
        if (error instanceof HttpResponseError) {
            const data = parseJson<ErrorBody & Record<string, unknown>>(
                error.response.data,
            );

            throw new ApiError(
                errorMessage(data, error.response.status),
                error.response.status,
                data,
            );
        }

        throw error;
    }
}

export function postJson<T>(url: string, body?: unknown): Promise<T> {
    return requestJson<T>('post', url, body ?? {});
}

export function deleteJson<T>(url: string): Promise<T> {
    return requestJson<T>('delete', url);
}
