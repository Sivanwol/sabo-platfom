import { Head, usePage } from '@inertiajs/react';

import AppSignatureFooter from '@/Components/AppSignatureFooter';
import { ping } from '@/routes/api/v1';
import type { SharedPageProps } from '@/types/shared';

export default function Home() {
    const { app, auth, featureToggles, translations } = usePage<SharedPageProps>().props;
    const copy = translations.app.home;
    const footerCopy = translations.app.footer;
    const authCopy = translations.app.auth as Record<string, string>;

    return (
        <>
            <Head title={copy.title} />
            <main className="sabo-platform-shell">
                <div className="mx-auto flex min-h-screen max-w-7xl flex-col justify-between gap-10 px-6 py-10 lg:px-10">
                    <section className="grid flex-1 items-center gap-8 lg:grid-cols-[1.08fr_0.92fr]">
                        <div className="space-y-7">
                            <div className="sabo-wordmark">
                                <span className="sabo-wordmark__dot"></span>
                                <span>{app.name}</span>
                            </div>

                            <div className="space-y-5">
                                <p className="sabo-kicker">{copy.eyebrow}</p>
                                <h1 className="max-w-4xl text-5xl font-semibold tracking-tight text-stone-950 sm:text-6xl">
                                    {copy.title}
                                </h1>
                            </div>

                            <p className="max-w-3xl text-lg leading-8 text-stone-600">
                                {copy.description}
                            </p>

                            <div className="flex flex-wrap gap-4">
                                <a
                                    href={auth.user === null ? app.urls.register : app.urls.messages}
                                    className="inline-flex items-center rounded-full bg-stone-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-stone-800"
                                >
                                    {auth.user === null ? authCopy.register : authCopy.messages}
                                </a>

                                <a
                                    href={auth.user === null ? app.urls.login : app.urls.backoffice}
                                    className="inline-flex items-center rounded-full border border-stone-300 bg-white/70 px-6 py-3 text-sm font-semibold text-stone-700 transition hover:border-stone-400 hover:bg-white"
                                >
                                    {auth.user === null ? authCopy.login : copy.primary_cta}
                                </a>

                                <a
                                    href={ping.url()}
                                    className="inline-flex items-center rounded-full border border-stone-300 bg-white/70 px-6 py-3 text-sm font-semibold text-stone-700 transition hover:border-stone-400 hover:bg-white"
                                >
                                    {copy.secondary_cta}
                                </a>
                            </div>

                            <article className="rounded-[2rem] border border-stone-200/80 bg-white/80 p-6 shadow-[0_30px_80px_-40px_rgba(120,53,15,0.35)] backdrop-blur">
                                <div className="text-sm font-medium text-amber-700">
                                    {copy.insight_title}
                                </div>
                                <div className="mt-3 text-base leading-7 text-stone-600">
                                    {copy.insight_description}
                                </div>
                            </article>
                        </div>

                        <div className="sabo-platform-stage">
                            <article className="sabo-platform-card">
                                <div className="text-sm font-medium text-stone-500">
                                    {app.locale.toUpperCase()}
                                </div>
                                <div className="mt-3 text-2xl font-semibold text-stone-950">
                                    {auth.user === null ? authCopy.public_auth : copy.phone_auth}
                                </div>
                            </article>

                            <article className="sabo-platform-card sabo-platform-card--accent">
                                <div className="text-sm font-medium text-stone-500">
                                    {featureToggles.platformPhoneOtpLogin ? copy.feature_on : copy.feature_off}
                                </div>
                                <div className="mt-3 text-2xl font-semibold text-stone-950">
                                    {auth.user === null ? authCopy.public_identity : copy.admin_auth}
                                </div>
                            </article>

                            <div className="sabo-platform-orb"></div>
                        </div>
                    </section>

                    <AppSignatureFooter copy={footerCopy} href={app.signature.url} />
                </div>
            </main>
        </>
    );
}
