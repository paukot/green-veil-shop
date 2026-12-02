/**
 * JSON in local storage, tolerant of everything that can go wrong with it: no `window` on the
 * server, storage disabled or full in the browser, and values written by an older version.
 */

/** The stored value if it is an array, otherwise an empty one. */
export function readStoredList<T>(key: string): T[] {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const raw = window.localStorage.getItem(key);
        const parsed: unknown = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? (parsed as T[]) : [];
    } catch {
        return [];
    }
}

export function writeStored(key: string, value: unknown): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Storage full or disabled: the in-memory state still works for this visit.
    }
}

export function removeStored(key: string): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.removeItem(key);
    } catch {
        // Nothing to remove.
    }
}

/** Run `onChange` when another tab writes `key`. */
export function onStoredChange(key: string, onChange: () => void): void {
    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener('storage', (event) => {
        if (event.key === key) {
            onChange();
        }
    });
}
