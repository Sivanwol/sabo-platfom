import { Head, usePage } from '@inertiajs/react';

export default function Home() {
    const { app, featureToggles, translations } = usePage().props;
    const copy = translations.app.home;

    return (
        <>
            <Head title={copy.title} />
            <main className="min-h-screen bg-[radial-gradient(circle_at_top,_rgba(245,158,11,0.18),_transparent_38%),linear-gradient(180deg,_#0c0a09_0%,_#1c1917_100%)]">
                <div className="mx-auto flex min-h-screen max-w-6xl flex-col justify-center gap-8 px-6 py-20 lg:px-10">
                    <div className="inline-flex w-fit rounded-full border border-amber-400/30 bg-amber-300/10 px-4 py-1 text-sm text-amber-200">
                        {copy.eyebrow}
                    </div>
                    <div className="grid gap-10 lg:grid-cols-[1.3fr_0.7fr]">
                        <section className="space-y-6">
                            <h1 className="max-w-3xl text-5xl font-semibold tracking-tight text-stone-50 sm:text-6xl">
                                {copy.title}
                            </h1>
                            <p className="max-w-2xl text-lg leading-8 text-stone-300">
                                {copy.description}
                            </p>
                            <div className="flex flex-wrap gap-4">
                                <a
                                    href="/backoffice"
                                    className="rounded-full bg-amber-300 px-6 py-3 text-sm font-semibold text-stone-950 transition hover:bg-amber-200"
                                >
                                    {copy.primary_cta}
                                </a>
                                <a
                                    href="/api/v1/ping"
                                    className="rounded-full border border-stone-700 px-6 py-3 text-sm font-semibold text-stone-100 transition hover:border-stone-500 hover:bg-stone-900"
                                >
                                    {copy.secondary_cta}
                                </a>
                            </div>
                        </section>
                        <section className="grid gap-4">
                            <article className="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl shadow-black/20 backdrop-blur">
                                <div className="text-sm text-stone-400">{app.locale.toUpperCase()}</div>
                                <div className="mt-3 text-xl font-semibold text-stone-50">{copy.phone_auth}</div>
                            </article>
                            <article className="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl shadow-black/20 backdrop-blur">
                                <div className="text-sm text-stone-400">
                                    {featureToggles.platformPhoneOtpLogin ? copy.feature_on : copy.feature_off}
                                </div>
                                <div className="mt-3 text-xl font-semibold text-stone-50">{copy.admin_auth}</div>
                            </article>
                        </section>
                    </div>
                </div>
            </main>
        </>
    );
}
