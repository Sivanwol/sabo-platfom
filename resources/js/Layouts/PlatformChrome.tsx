import type { PropsWithChildren } from 'react';
import { Link, usePage } from '@inertiajs/react';

import ImpersonationDock from '@/Components/Platform/ImpersonationDock';
import type { SharedPageProps } from '@/types/shared';

export default function PlatformChrome({ children }: PropsWithChildren) {
    const { app, auth, impersonation, translations } = usePage<SharedPageProps>().props;

    return (
        <>
            <header className="border-b border-stone-200/80 bg-white/80 backdrop-blur">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <Link href="/" className="text-sm font-semibold tracking-[0.18em] text-stone-900">
                        {app.name}
                    </Link>

                    <nav className="flex items-center gap-3 text-sm">
                        {auth.user === null ? (
                            <>
                                <Link href={app.urls.login} className="rounded-full border border-stone-300 px-4 py-2 font-medium text-stone-700 transition hover:border-stone-400 hover:bg-stone-50">
                                    {String(translations.app.auth.login)}
                                </Link>
                                <Link href={app.urls.register} className="rounded-full bg-stone-950 px-4 py-2 font-medium text-white transition hover:bg-stone-800">
                                    {String(translations.app.auth.register)}
                                </Link>
                            </>
                        ) : (
                            <>
                                <Link href={app.urls.messages} className="rounded-full border border-amber-300 bg-amber-50 px-4 py-2 font-medium text-amber-900 transition hover:bg-amber-100">
                                    {String(translations.app.auth.messages)}
                                    {auth.notifications.unreadCount > 0 ? ` (${auth.notifications.unreadCount})` : ''}
                                </Link>
                                <button
                                    type="button"
                                    onClick={async () => {
                                        await window.axios.post('/api/v1/public-auth/logout');
                                        window.location.assign('/');
                                    }}
                                    className="rounded-full border border-stone-300 px-4 py-2 font-medium text-stone-700 transition hover:border-stone-400 hover:bg-stone-50"
                                >
                                    {String(translations.app.auth.logout)}
                                </button>
                            </>
                        )}
                    </nav>
                </div>
            </header>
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
