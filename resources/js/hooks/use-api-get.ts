import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import type { ApiResource } from '@/types';

type ApiGet<T> = {
    /** The response's `data`, or null until the first load succeeds. */
    data: T | null;
    /** True until data arrives, and while a retry runs. */
    loading: boolean;
    /** True when the last load failed (an HTTP error or no network). */
    failed: boolean;
    retry: () => void;
};

/**
 * Loads one JSON API resource when the component mounts, with Inertia's
 * useHttp, and offers a retry. A cancelled request (StrictMode remounts the
 * component in development) is not a failure.
 */
export function useApiGet<T>(url: string): ApiGet<T> {
    const { get, cancel, processing, response } = useHttp<
        Record<string, never>,
        ApiResource<T>
    >({});
    const [failed, setFailed] = useState(false);

    const load = useCallback(() => {
        setFailed(false);

        get(url, {
            onHttpException: () => setFailed(true),
            onNetworkError: () => setFailed(true),
        }).catch(() => {
            // Failures are handled above; a cancelled request is ignored.
        });
    }, [get, url]);

    useEffect(() => {
        load();

        return cancel;
    }, [load, cancel]);

    return {
        data: response?.data ?? null,
        loading: processing || (response === null && !failed),
        failed,
        retry: load,
    };
}
