import { QueryClientProvider } from '@tanstack/react-query';
import type { PropsWithChildren } from 'react';

import { getBackofficeQueryClient } from './support/queryClient';

export default function QueryProvider({ children }: PropsWithChildren) {
    return (
        <QueryClientProvider client={getBackofficeQueryClient()}>
            {children}
        </QueryClientProvider>
    );
}
