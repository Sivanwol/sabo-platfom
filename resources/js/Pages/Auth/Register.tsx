import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Register() {
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [personaType, setPersonaType] = useState<'business' | 'delivery'>('business');
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<string | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const submit = async () => {
        setIsSubmitting(true);
        setError(null);
        setSuccess(null);

        try {
            const response = await window.axios.post('/api/v1/public-auth/register', {
                name,
                email,
                password,
                password_confirmation: passwordConfirmation,
                persona_type: personaType,
            });

            setSuccess(response.data.message);
            window.setTimeout(() => {
                window.location.assign(response.data.data.redirect);
            }, 900);
        } catch (exception) {
            setError('לא הצלחנו להשלים את ההרשמה. בדקו שהאימייל פנוי והסיסמה עומדת בדרישות.');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <>
            <Head title="הרשמה" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.18),_transparent_30%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-10 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-2xl rounded-[2rem] border border-stone-200/80 bg-white/92 p-8 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">פתיחת משתמש ציבורי</p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight text-stone-950">נרשמים לאזור ההודעות</h1>
                    <p className="mt-4 text-base leading-7 text-stone-600">כרגע ההזדהות הציבורית פועלת באמצעות אימייל בלבד. אחרי ההרשמה נשלח לכם קישור אימות, וכשתאשרו אותו תיכנסו אוטומטית לתיבת ההודעות.</p>

                    <div className="mt-8 grid gap-5 sm:grid-cols-2">
                        <label className="block space-y-2 sm:col-span-2">
                            <span className="text-sm font-medium text-stone-700">שם מלא</span>
                            <input value={name} onChange={(event) => setName(event.target.value)} type="text" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>

                        <label className="block space-y-2 sm:col-span-2">
                            <span className="text-sm font-medium text-stone-700">אימייל</span>
                            <input value={email} onChange={(event) => setEmail(event.target.value)} type="email" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>

                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">סיסמה</span>
                            <input value={password} onChange={(event) => setPassword(event.target.value)} type="password" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>

                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-stone-700">אישור סיסמה</span>
                            <input value={passwordConfirmation} onChange={(event) => setPasswordConfirmation(event.target.value)} type="password" className="w-full rounded-2xl border border-stone-300 bg-white px-4 py-3 text-stone-950 shadow-sm outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100" />
                        </label>
                    </div>

                    <div className="mt-6 rounded-[1.5rem] border border-stone-200 bg-stone-50/80 p-4">
                        <div className="text-sm font-medium text-stone-800">לאיזה סוג משתמש לשייך את החשבון עכשיו?</div>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2">
                            <button type="button" onClick={() => setPersonaType('business')} className={`rounded-[1.25rem] border px-4 py-4 text-right transition ${personaType === 'business' ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300'}`}>
                                <div className="text-sm font-semibold">עסקי</div>
                                <div className="mt-1 text-sm">ניצור פרופיל עסקי בסיסי להמשך השלמה.</div>
                            </button>
                            <button type="button" onClick={() => setPersonaType('delivery')} className={`rounded-[1.25rem] border px-4 py-4 text-right transition ${personaType === 'delivery' ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300'}`}>
                                <div className="text-sm font-semibold">שליח</div>
                                <div className="mt-1 text-sm">ניצור פרופיל שליח בסיסי להמשך השלמה.</div>
                            </button>
                        </div>
                    </div>

                    {error ? <div className="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div> : null}
                    {success ? <div className="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{success}</div> : null}

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        <button type="button" onClick={() => void submit()} disabled={isSubmitting} className="inline-flex items-center justify-center rounded-full bg-stone-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-60">
                            {isSubmitting ? 'פותחים חשבון...' : 'הרשמה ושליחת קישור אימות'}
                        </button>
                        <Link href="/login" className="text-sm font-medium text-stone-700 hover:text-stone-950">כבר יש לי חשבון</Link>
                    </div>
                </div>
            </main>
        </>
    );
}
