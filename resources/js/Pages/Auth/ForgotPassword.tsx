import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function ForgotPassword() {
    const [email, setEmail] = useState('');
    const [message, setMessage] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const submit = async () => {
        setIsSubmitting(true);
        setError(null);
        setMessage(null);

        try {
            const response = await window.axios.post('/api/v1/public-auth/forgot-password', { email });
            setMessage(response.data.message);
        } catch (exception) {
            setError('לא הצלחנו לשלוח קישור איפוס כרגע. נסו שוב בעוד רגע.');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <>
            <Head title="שחזור סיסמה" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.18),_transparent_30%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-10 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-xl rounded-[2rem] border border-stone-200/80 bg-white/92 p-8 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">איפוס סיסמה</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight text-stone-950">שליחת קישור לאיפוס</h1>
                    <p className="mt-4 text-base leading-7 text-stone-600">מזינים את האימייל, מקבלים קישור, מגדירים סיסמה חדשה וחוזרים להתחברות רגילה.</p>

                    <label className="mt-8 block space-y-2">
                        <span className="text-sm font-medium text-stone-700">אימייל</span>
                        <input value={email} onChange={(event) => setEmail(event.target.value)} type="email" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                    </label>

                    {message ? <div className="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{message}</div> : null}
                    {error ? <div className="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div> : null}

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        <button type="button" onClick={() => void submit()} disabled={isSubmitting} className="inline-flex items-center justify-center rounded-full bg-stone-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-60">
                            {isSubmitting ? 'שולחים...' : 'שליחת קישור'}
                        </button>
                        <Link href="/login" className="text-sm font-medium text-stone-700 hover:text-stone-950">חזרה להתחברות</Link>
                    </div>
                </div>
            </main>
        </>
    );
}
