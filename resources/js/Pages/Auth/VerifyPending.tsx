import { Head, Link } from '@inertiajs/react';

export default function VerifyPending() {
    return (
        <>
            <Head title="אימות אימייל" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.18),_transparent_30%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-10 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-2xl rounded-[2rem] border border-stone-200/80 bg-white/92 p-8 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">אימות חשבון</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight text-stone-950">שלחנו לכם קישור לאימייל</h1>
                    <p className="mt-4 text-base leading-7 text-stone-600">החשבון נוצר בהצלחה, אבל הכניסה אליו תושלם רק אחרי שתלחצו על קישור האימות שנשלח אליכם. אחרי הלחיצה תעברו אוטומטית לתיבת ההודעות.</p>

                    <div className="mt-8 flex flex-wrap items-center gap-3">
                        <Link href="/login" className="rounded-full border border-stone-300 px-5 py-3 text-sm font-semibold text-stone-700 transition hover:border-stone-400 hover:bg-stone-50">
                            חזרה להתחברות
                        </Link>
                        <Link href="/" className="rounded-full bg-stone-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-stone-800">
                            חזרה לעמוד הבית
                        </Link>
                    </div>
                </div>
            </main>
        </>
    );
}
