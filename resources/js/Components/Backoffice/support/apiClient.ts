import axios, {
    type AxiosInstance,
    type AxiosRequestConfig,
    type AxiosResponse,
    type Method as AxiosMethod,
} from 'axios';

import type { WayfinderRequestTarget } from '@/types/routing';

interface NormalizedWayfinderTarget {
    method: AxiosMethod;
    url: string;
}

export const backofficeApiClient: AxiosInstance = axios.create({
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export function normalizeWayfinderTarget(target: WayfinderRequestTarget): NormalizedWayfinderTarget {
    if (typeof target === 'string') {
        return {
            method: 'get',
            url: target,
        };
    }

    return {
        method: (target.method ?? 'get') as AxiosMethod,
        url: target.url,
    };
}

export async function requestWithWayfinder<TResponse = unknown, TRequest = unknown>(
    target: WayfinderRequestTarget,
    config: AxiosRequestConfig<TRequest> = {},
): Promise<AxiosResponse<TResponse, TRequest>> {
    const { method, url } = normalizeWayfinderTarget(target);

    return backofficeApiClient.request<TResponse, AxiosResponse<TResponse, TRequest>, TRequest>({
        method,
        url,
        ...config,
    });
}
