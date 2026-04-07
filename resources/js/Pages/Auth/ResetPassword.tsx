import { Head } from '@inertiajs/react';
import { useState } from 'react';

interface ResetPasswordProps {
    email: string;
    token: string;
}

export default function ResetPassword({ email, token }: ResetPasswordProps) {
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const submit = async () => {
        setIsSubmitting(true);
        setError(null);

        try {
            const response = await window.axios.post('/api/v1/public-auth/reset-password', {
                email,
                token,
                password,
                password_confirmation: passwordConfirmation,
            });

            window.location.assign(response.data.data.redirect);
        } catch (exception) {
            setError('לא הצלחנו לעדכן את הסיסמה. בדקו שהקישור עדיין תקף וששתי הסיסמאות זהות.');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <>
            <Head title="הגדרת סיסמה חדשה" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.18),_transparent_30%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-10 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-xl rounded-[2rem] border border-stone-200/80 bg-white/92 p-8 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">איפוס סיסמה</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight text-stone-950">קביעת סיסמה חדשה</h1>
                    <p className="mt-4 text-base leading-7 text-stone-600">החשבון עבור <span className="font-semibold text-stone-900">{email}</span> יקבל סיסמה חדשה, ואחרי זה תחזרו להתחברות רגילה.</p>

                    <div className="mt-8 space-y-5">
                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">סיסמה חדשה</span>
                            <input value={password} onChange={(event) => setPassword(event.target.value)} type="password" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>
                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">אישור סיסמה</span>
                            <input value={passwordConfirmation} onChange={(event) => setPasswordConfirmation(event.target.value)} type="password" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>
                    </div>

                    {error ? <div className="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div> : null}

                    <button type="button" onClick={() => void submit()} disabled={isSubmitting} className="mt-6 inline-flex w-full items-center justify-center rounded-full bg-stone-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-60">
                        {isSubmitting ? 'שומרים...' : 'שמירת סיסמה חדשה'}
                    </button>
                </div>
            </main>
        </>
    );
}
