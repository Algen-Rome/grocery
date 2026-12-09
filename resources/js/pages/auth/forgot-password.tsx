import { Head, useForm, Link } from '@inertiajs/react';
import { FormEventHandler, ChangeEvent } from 'react';

interface ForgotPasswordForm {
    email: string;
    phone: string;
    password: string;
    password_confirmation: string;
    [key: string]: string;
}

export default function ForgotPassword() {
    const { data, setData, post, processing, errors, reset } = useForm<ForgotPasswordForm>({
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/forgot-password', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };


    return (
        <div className="fixed inset-0 z-[9999] w-full min-h-screen bg-[#1b5335] flex items-center justify-center p-4 font-sans text-gray-900 overflow-y-auto">
            <Head title="Reset Password" />

            <div className="bg-white w-full max-w-[480px] rounded-2xl shadow-xl overflow-hidden flex flex-col items-center px-10 py-12 my-auto">
                <div className="bg-[#1b5335] text-white font-black text-xs tracking-wider uppercase px-8 py-3 rounded-full mb-8 shadow-sm">
                    Grocery Store
                </div>

                <div className="w-full text-left mb-5">
                    <h1 className="text-xl font-bold text-gray-900">Reset Password</h1>
                    <p className="text-xs text-gray-400 mt-1">
                        Verify your registered email address and phone number to set a new password.
                    </p>
                </div>

                <form onSubmit={submit} className="w-full space-y-3.5">
                    <div>
                        <label htmlFor="email" className="block text-xs font-bold text-gray-800 mb-1">
                            Email Address
                        </label>
                        <input
                            id="email"
                            type="email"
                            value={data.email}
                            onChange={(e: ChangeEvent<HTMLInputElement>) => setData('email', e.target.value)}
                            className="w-full bg-gray-100 border-none rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1b5335]"
                            required
                        />
                        {errors.email && <p className="mt-1 text-xs text-red-500 font-semibold">{errors.email}</p>}
                    </div>

                    <div>
                        <label htmlFor="phone" className="block text-xs font-bold text-gray-800 mb-1">
                            Registered Phone Number
                        </label>
                        <input
                            id="phone"
                            type="tel"
                            placeholder="e.g. 0917 123 4567"
                            value={data.phone}
                            onChange={(e: ChangeEvent<HTMLInputElement>) => setData('phone', e.target.value)}
                            className="w-full bg-gray-100 border-none rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1b5335]"
                            required
                        />
                        {errors.phone && <p className="mt-1 text-xs text-red-500 font-semibold">{errors.phone}</p>}
                    </div>

                    <div>
                        <label htmlFor="password" className="block text-xs font-bold text-gray-800 mb-1">
                            New Password (min 8 characters)
                        </label>
                        <input
                            id="password"
                            type="password"
                            value={data.password}
                            onChange={(e: ChangeEvent<HTMLInputElement>) => setData('password', e.target.value)}
                            className="w-full bg-gray-100 border-none rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1b5335]"
                            required
                        />
                        {errors.password && <p className="mt-1 text-xs text-red-500 font-semibold">{errors.password}</p>}
                    </div>

                    <div>
                        <label htmlFor="password_confirmation" className="block text-xs font-bold text-gray-800 mb-1">
                            Confirm New Password
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e: ChangeEvent<HTMLInputElement>) => setData('password_confirmation', e.target.value)}
                            className="w-full bg-gray-100 border-none rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1b5335]"
                            required
                        />
                        {errors.password_confirmation && (
                            <p className="mt-1 text-xs text-red-500 font-semibold">{errors.password_confirmation}</p>
                        )}

                    </div>

                    <div className="pt-3 space-y-4 text-center">
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full bg-[#1b5335] text-white font-bold text-sm py-3.5 rounded-xl hover:bg-[#154129] transition shadow-md disabled:opacity-50"
                        >
                            Reset Password
                        </button>

                        <p className="text-xs text-gray-400 font-semibold">
                            Remembered your password?{' '}
                            <Link href={route('login')} className="text-gray-900 font-bold hover:underline">
                                Back to Log In
                            </Link>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    );
}
