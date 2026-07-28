import { useEffect, useRef } from 'react';
import { motion } from 'framer-motion';
import { CheckCircle2, Mail, MoonStar, TriangleAlert } from 'lucide-react';
import type { LoginBoot } from '../types';
import { useLogin } from '../hooks/useLogin';
import { InputField } from './InputField';
import { PasswordField } from './PasswordField';
import { Button } from './Button';

const item = {
    hidden: { opacity: 0, y: 22 },
    visible: { opacity: 1, y: 0, transition: { type: 'spring' as const, stiffness: 260, damping: 26 } },
};

/** Frosted glass card with animated gold/emerald border, reflections and the full sign-in flow. */
export function LoginCard({ boot }: { boot: LoginBoot }) {
    const { values, errors, formError, loading, success, setField, submit } = useLogin(boot.csrf);

    // Bind submit natively so preventDefault is guaranteed to run before the
    // browser's default form navigation (React 19's delegated onSubmit let the
    // native POST through), and hard-guard against double submission.
    const formRef = useRef<HTMLFormElement | null>(null);
    const submitRef = useRef(submit);
    const busyRef = useRef(false);
    submitRef.current = submit;

    useEffect(() => {
        const form = formRef.current;
        if (!form) return;

        const handle = (event: SubmitEvent) => {
            event.preventDefault();
            if (busyRef.current) return;
            busyRef.current = true;
            void submitRef.current().finally(() => { busyRef.current = false; });
        };

        form.addEventListener('submit', handle);
        return () => form.removeEventListener('submit', handle);
    }, []);

    return (
        <div className="relative">
            {/* Floating glow behind the card */}
            <div aria-hidden="true" className="absolute -inset-10 -z-10">
                <div className="absolute left-6 top-4 h-64 w-64 rounded-full bg-emerald-500/20 blur-3xl animate-glow-pulse" />
                <div className="absolute bottom-2 right-4 h-56 w-56 rounded-full bg-gold/15 blur-3xl animate-glow-pulse [animation-delay:2.4s]" />
            </div>

            {/* Animated gradient border */}
            <div className="relative overflow-hidden rounded-[24px] p-px">
                <div
                    aria-hidden="true"
                    className="absolute inset-[-200%] animate-spin-slow bg-[conic-gradient(from_0deg,transparent_0deg,rgba(212,175,55,0.55)_50deg,transparent_110deg,transparent_180deg,rgba(16,185,129,0.45)_230deg,transparent_290deg)]"
                />

                {/* Card */}
                <div className="relative rounded-[23px] border border-gold/20 bg-night-900/70 p-7 shadow-[0_40px_80px_-24px_rgba(0,0,0,0.75)] backdrop-blur-2xl sm:p-9">
                    {/* Glass reflections */}
                    <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 h-28 rounded-t-[23px] bg-gradient-to-b from-white/[0.08] to-transparent" />
                    <div aria-hidden="true" className="pointer-events-none absolute -left-24 top-0 h-full w-40 -skew-x-12 bg-gradient-to-r from-transparent via-white/[0.04] to-transparent" />

                    {/* Header */}
                    <motion.div variants={item} className="relative text-center">
                        <span className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/25 to-gold/20 ring-1 ring-gold/30">
                            <MoonStar aria-hidden="true" className="h-7 w-7 text-gold-soft" />
                        </span>
                        <h1 className="mt-4 font-display text-2xl font-bold tracking-tight text-white">Welcome Back</h1>
                        <p lang="ar" dir="rtl" className="mt-1 font-arabic text-xl text-gold">السلام عليكم</p>
                        <p className="mt-1.5 text-sm text-gray-400">Sign in to continue your journey.</p>
                    </motion.div>

                    {/* Banners */}
                    <div aria-live="polite" className="relative">
                        {boot.status && (
                            <motion.p variants={item} className="mt-5 flex items-center gap-2 rounded-xl border border-emerald-400/25 bg-emerald-400/10 px-4 py-2.5 text-xs text-emerald-200">
                                <CheckCircle2 aria-hidden="true" className="h-4 w-4 shrink-0" /> {boot.status}
                            </motion.p>
                        )}
                        {formError && (
                            <motion.p initial={{ opacity: 0, y: -6 }} animate={{ opacity: 1, y: 0 }} role="alert"
                                className="mt-5 flex items-center gap-2 rounded-xl border border-rose-400/25 bg-rose-400/10 px-4 py-2.5 text-xs text-rose-200">
                                <TriangleAlert aria-hidden="true" className="h-4 w-4 shrink-0" /> {formError}
                            </motion.p>
                        )}
                        {success && (
                            <motion.p initial={{ opacity: 0, y: -6 }} animate={{ opacity: 1, y: 0 }}
                                className="mt-5 flex items-center gap-2 rounded-xl border border-emerald-400/25 bg-emerald-400/10 px-4 py-2.5 text-xs text-emerald-200">
                                <CheckCircle2 aria-hidden="true" className="h-4 w-4 shrink-0" /> Signed in — taking you to your workspace…
                            </motion.p>
                        )}
                    </div>

                    {/* Form */}
                    <form ref={formRef} noValidate className="relative mt-6 space-y-4">
                        <motion.div variants={item}>
                            <InputField
                                id="email" label="Email address" type="email" icon={Mail}
                                autoComplete="username" autoFocus required
                                value={values.email}
                                onChange={e => setField('email', e.target.value)}
                                error={errors.email?.[0]}
                            />
                        </motion.div>

                        <motion.div variants={item}>
                            <PasswordField
                                id="password" label="Password"
                                autoComplete="current-password" required
                                value={values.password}
                                onChange={e => setField('password', e.target.value)}
                                error={errors.password?.[0]}
                            />
                        </motion.div>

                        <motion.div variants={item} className="flex items-center justify-between text-sm">
                            <label className="flex cursor-pointer select-none items-center gap-2 text-gray-300">
                                <input
                                    type="checkbox"
                                    checked={values.remember}
                                    onChange={e => setField('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-white/20 bg-white/5 text-emerald-500 accent-emerald-500 focus:ring-2 focus:ring-emerald-400/40 focus:ring-offset-0"
                                />
                                Remember me
                            </label>
                            {boot.canResetPassword && (
                                <a href={boot.forgotUrl}
                                   className="rounded text-emerald-300 transition-colors hover:text-gold-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400/50">
                                    Forgot Password?
                                </a>
                            )}
                        </motion.div>

                        <motion.div variants={item}>
                            <Button type="submit" loading={loading}>
                                {loading ? 'Signing in…' : 'Sign In'}
                            </Button>
                        </motion.div>
                    </form>

                </div>
            </div>
        </div>
    );
}
