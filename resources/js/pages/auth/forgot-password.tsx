import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';
import { Mail, Check, ArrowLeft } from 'lucide-react';

type Step = 'request' | 'check_email' | 'reset' | 'success';

export default function ForgotPassword() {
    const [step, setStep] = useState<Step>('request');
    const [resentNotice, setResentNotice] = useState(false);

    const lookupForm = useForm({
        login: '',
    });

    const resetForm = useForm({
        password: '',
        password_confirmation: '',
    });

    const handleLookupSubmit: FormEventHandler = (e) => {
        e.preventDefault();
        lookupForm.post('/forgot-password/lookup', {
            preserveScroll: true,
            onSuccess: () => {
                setResentNotice(false);
                setStep('check_email');
            },
        });
    };

    const handleResend = () => {
        lookupForm.post('/forgot-password/lookup', {
            preserveScroll: true,
            onSuccess: () => setResentNotice(true),
        });
    };

    const handleResetSubmit: FormEventHandler = (e) => {
        e.preventDefault();
        resetForm.post('/forgot-password/reset', {
            preserveScroll: true,
            onSuccess: () => {
                resetForm.reset();
                setStep('success');
            },
        });
    };

    return (
        <div className="fixed inset-0 z-[9999] w-full min-h-screen bg-[#27512e] flex justify-center font-sans text-gray-900 overflow-y-auto">
            <Head
                title={
                    step === 'request'
                        ? 'Forgot Password'
                        : step === 'check_email'
                            ? 'Check Your Email'
                            : step === 'reset'
                                ? 'Reset Password'
                                : 'Password Updated'
                }
            />

            <div className="w-full max-w-[540px] min-h-screen bg-white flex flex-col items-center justify-center px-8 sm:px-14 py-12 shadow-2xl">
                {/* SCREEN 1: FORGOT PASSWORD */}
                {step === 'request' && (
                    <div className="w-full max-w-[360px] flex flex-col items-center text-center">
                        <h1 className="text-[32px] font-extrabold text-black tracking-tight mb-3">
                            Forgot Password
                        </h1>
                        <p className="text-xs font-medium text-gray-400 leading-relaxed max-w-[260px] mb-8">
                            Enter the email address linked to your grocery account. We&apos;ll send you a reset link.
                        </p>

                        <form onSubmit={handleLookupSubmit} className="w-full text-left space-y-5">
                            <div>
                                <label htmlFor="login" className="block text-[11px] font-bold text-gray-900 mb-1.5">
                                    Email or Username
                                </label>
                                <input
                                    id="login"
                                    type="text"
                                    placeholder="example@example.com"
                                    value={lookupForm.data.login}
                                    onChange={(e) => lookupForm.setData('login', e.target.value)}
                                    className="w-full bg-[#efefef] border border-gray-300 rounded px-3.5 py-2.5 text-xs text-gray-800 placeholder-gray-400 shadow-inner focus:outline-none focus:ring-2 focus:ring-[#35633a] focus:bg-white"
                                    required
                                />
                                {lookupForm.errors.login && (
                                    <p className="mt-1.5 text-xs text-red-600 font-semibold">
                                        {lookupForm.errors.login}
                                    </p>
                                )}
                            </div>

                            <button
                                type="submit"
                                disabled={lookupForm.processing}
                                className="w-full bg-[#35633a] hover:bg-[#2a502e] text-white font-bold text-xs py-3 rounded shadow-sm transition disabled:opacity-50"
                            >
                                {lookupForm.processing ? 'Sending...' : 'Send Reset Link'}
                            </button>
                        </form>

                        <Link
                            href={route('login')}
                            className="mt-6 inline-flex items-center gap-1.5 text-xs font-bold text-gray-900 hover:underline"
                        >
                            <ArrowLeft className="w-3.5 h-3.5" />
                            Back to Login
                        </Link>
                    </div>
                )}

                {/* SCREEN 2: CHECK YOUR EMAIL */}
                {step === 'check_email' && (
                    <div className="w-full max-w-[360px] flex flex-col items-center text-center">
                        <h1 className="text-[28px] font-extrabold text-[#2e5833] tracking-tight mb-7">
                            Check Your Email
                        </h1>

                        <button
                            type="button"
                            onClick={() => setStep('reset')}
                            title="Open password reset form"
                            className="w-20 h-20 rounded-xl bg-[#e6efe6] hover:bg-[#d8e7d8] flex items-center justify-center shadow-sm transition mb-6 cursor-pointer group"
                        >
                            <Mail className="w-8 h-8 text-[#2e5833] group-hover:scale-105 transition" strokeWidth={2.2} />
                        </button>

                        <p className="text-xs font-medium text-gray-400 leading-relaxed max-w-[240px] mb-6">
                            We&apos;ve sent a password reset link to your email address.
                        </p>

                        {resentNotice && (
                            <p className="text-[11px] font-bold text-[#2e5833] mb-4">
                                Reset link re-sent to {lookupForm.data.login}!
                            </p>
                        )}

                        <div className="w-full space-y-2.5">
                            <button
                                type="button"
                                onClick={() => setStep('reset')}
                                className="w-full bg-[#35633a] hover:bg-[#2a502e] text-white font-bold text-xs py-3 rounded shadow-sm transition"
                            >
                                Open Reset Link
                            </button>

                            <Link
                                href={route('login')}
                                className="block w-full bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold text-xs py-2.5 rounded transition"
                            >
                                Back to log in
                            </Link>
                        </div>

                        <p className="mt-5 text-[11px] font-bold text-gray-900">
                            Didn&apos;t receive it?{' '}
                            <button
                                type="button"
                                onClick={handleResend}
                                disabled={lookupForm.processing}
                                className="underline hover:text-[#2e5833] disabled:opacity-50"
                            >
                                Resend email
                            </button>
                        </p>
                    </div>
                )}
                {/* SCREEN 3: CREATE NEW PASSWORD */}
                {step === 'reset' && (
                    <div className="w-full max-w-[360px] flex flex-col items-center text-center">
                        <h1 className="text-[28px] font-extrabold text-[#2e5833] tracking-tight mb-3">
                            Create New Password
                        </h1>
                        <p className="text-xs font-medium text-gray-400 leading-relaxed max-w-[240px] mb-8">
                            Enter a new password with at least 8 characters for your account.
                        </p>

                        <form onSubmit={handleResetSubmit} className="w-full text-left space-y-4">
                            <div>
                                <label htmlFor="password" className="block text-[11px] font-bold text-gray-900 mb-1.5">
                                    New Password
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    placeholder="••••••••"
                                    value={resetForm.data.password}
                                    onChange={(e) => resetForm.setData('password', e.target.value)}
                                    className="w-full bg-[#efefef] border border-gray-300 rounded px-3.5 py-2.5 text-xs text-gray-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-[#35633a] focus:bg-white"
                                    required
                                />
                                {resetForm.errors.password && (
                                    <p className="mt-1.5 text-xs text-red-600 font-semibold">
                                        {resetForm.errors.password}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="password_confirmation"
                                    className="block text-[11px] font-bold text-gray-900 mb-1.5"
                                >
                                    Confirm New Password
                                </label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    placeholder="••••••••"
                                    value={resetForm.data.password_confirmation}
                                    onChange={(e) => resetForm.setData('password_confirmation', e.target.value)}
                                    className="w-full bg-[#efefef] border border-gray-300 rounded px-3.5 py-2.5 text-xs text-gray-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-[#35633a] focus:bg-white"
                                    required
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={resetForm.processing}
                                className="w-full bg-[#35633a] hover:bg-[#2a502e] text-white font-bold text-xs py-3 rounded shadow-sm transition mt-2 disabled:opacity-50"
                            >
                                {resetForm.processing ? 'Updating...' : 'Reset Password'}
                            </button>
                        </form>
                    </div>
                )}

                {/* SCREEN 4: PASSWORD UPDATED */}
                {step === 'success' && (
                    <div className="w-full max-w-[360px] flex flex-col items-center text-center">
                        <h1 className="text-[28px] font-extrabold text-[#2e5833] tracking-tight mb-7">
                            Password Updated!
                        </h1>

                        <div className="w-20 h-20 rounded-xl bg-[#e6efe6] flex items-center justify-center shadow-sm mb-6">
                            <Check className="w-8 h-8 text-[#2e5833]" strokeWidth={2.5} />
                        </div>

                        <p className="text-xs font-medium text-gray-400 leading-relaxed max-w-[260px] mb-8">
                            Your password has been successfully changed. You can now sign in.
                        </p>

                        <Link
                            href={route('login')}
                            className="w-full bg-[#35633a] hover:bg-[#2a502e] text-white font-bold text-xs py-3 rounded shadow-sm transition block"
                        >
                            Login Now
                        </Link>
                    </div>
                )}
            </div>
        </div>
    );
}
