import type { PropsWithChildren } from 'react';
import { usePage } from '@inertiajs/react';

import ImpersonationDock from '@/Components/Platform/ImpersonationDock';
import type { SharedPageProps } from '@/types/shared';

export default function PlatformChrome({ children }: PropsWithChildren) {
    const { impersonation, translations } = usePage<SharedPageProps>().props;

    return (
        <>
            {children}
            {impersonation.active ? (
                <ImpersonationDock
                    copy={translations.app.impersonation}
                    impersonator={impersonation.impersonator}
                    leaveUrl={impersonation.leaveUrl}
                    target={impersonation.target}
                />
            ) : null}
        </>
    );
}
