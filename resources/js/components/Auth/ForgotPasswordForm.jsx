import React, { useEffect, useRef, useState } from 'react';
import { apiRequest, extractErrorMessages } from '../../services/api';
import Swal from 'sweetalert2';
import Captcha from '../Common/Captcha';

export default function ForgotPasswordForm({ locale, onGoLogin, t }) {
    const [email, setEmail] = useState('');
    const [loading, setLoading] = useState(false);
    const captchaRef = useRef(null);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);

        const captchaToken = captchaRef.current?.getResponse();

        if (!captchaToken) {
            Swal.fire(t('common.error'), 'Please complete captcha.', 'error');
            setLoading(false);
            return;
        }

        try {
            await apiRequest(`/api/${locale}/auth/forgot-password`, {
                method: 'POST',
                body: JSON.stringify({
                    email,
                    'g-recaptcha-response': captchaToken,
                }),
            });

            captchaRef.current?.reset();

            Swal.fire({
                title: t('auth.forgotSuccessTitle'),
                html: t('auth.forgotSuccessText', { email }),
                icon: 'success',
                confirmButtonText: t('auth.gotIt'),
                confirmButtonColor: '#3085d6',
            }).then(() => {
                onGoLogin();
            });
        } catch (err) {
            const messages = extractErrorMessages(err);
            Swal.fire({
                title: t('common.error'),
                html: messages.join('<br>'),
                icon: 'error'
            });

            captchaRef.current?.reset();
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto mt-10 w-full max-w-sm rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 className="mb-5 text-center text-2xl font-semibold text-gray-800">
                {t('auth.forgotPasswordTitle')}
            </h2>


            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        {t('auth.email')} <span className="text-red-500">*</span>
                    </label>

                    <input
                        type="email"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    />
                </div>

                <Captcha ref={captchaRef} locale={locale} />

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? t('auth.sending') : t('auth.sendResetLink')}
                </button>
            </form>


            <hr className="my-5 border-gray-200" />

            <div className="flex gap-2">
                <button
                    onClick={onGoLogin}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    {t('auth.goToLogin')}
                </button>
            </div>
        </div>
    );
}
