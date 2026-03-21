import { QueryClient } from '@tanstack/react-query';

let backofficeQueryClient: QueryClient | undefined;

export function getBackofficeQueryClient(): QueryClient {
    if (!backofficeQueryClient) {
        backofficeQueryClient = new QueryClient({
            defaultOptions: {
                mutations: {
                    networkMode: 'online',
                },
                queries: {
                    gcTime: 1000 * 60 * 10,
                    refetchOnWindowFocus: false,
                    retry: 1,
                    staleTime: 1000 * 30,
                },
            },
        });
    }

    return backofficeQueryClient;
}
