import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Login() {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [remember, setRemember] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const submit = async () => {
        setIsSubmitting(true);
        setError(null);

        try {
            const response = await window.axios.post('/api/v1/public-auth/login', {
                email,
                password,
                remember,
            });

            window.location.assign(response.data.data.redirect);
        } catch (exception) {
            setError('לא הצלחנו להתחבר. בדקו את האימייל, הסיסמה ואימות החשבון.');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <>
            <Head title="התחברות" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.18),_transparent_30%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-10 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-xl rounded-[2rem] border border-stone-200/80 bg-white/92 p-8 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">כניסה למשתמש</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight text-stone-950">התחברות לאזור ההודעות</h1>
                    <p className="mt-4 text-base leading-7 text-stone-600">הגישה למשתמשים ציבוריים מבוססת אימייל מאומת. אחרי ההתחברות נעביר אתכם ישר לתיבת ההודעות.</p>

                    <div className="mt-8 space-y-5">
                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">אימייל</span>
                            <input value={email} onChange={(event) => setEmail(event.target.value)} type="email" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>

                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">סיסמה</span>
                            <input value={password} onChange={(event) => setPassword(event.target.value)} type="password" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>

                        <label className="flex items-center gap-3 text-sm text-stone-600">
                            <input checked={remember} onChange={(event) => setRemember(event.target.checked)} type="checkbox" className="h-4 w-4 rounded border-stone-300 text-amber-600 focus:ring-amber-500" />
                            זכור אותי במכשיר הזה
                        </label>

                        {error ? <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div> : null}

                        <button type="button" onClick={() => void submit()} disabled={isSubmitting} className="inline-flex w-full items-center justify-center rounded-full bg-stone-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-60">
                            {isSubmitting ? 'מתחברים...' : 'התחברות'}
                        </button>
                    </div>

                    <div className="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <Link href="/forgot-password" className="font-medium text-amber-800 hover:text-amber-900">שכחתי סיסמה</Link>
                        <Link href="/register" className="font-medium text-stone-700 hover:text-stone-950">עדיין אין לי חשבון</Link>
                    </div>
                </div>
            </main>
        </>
    );
}
