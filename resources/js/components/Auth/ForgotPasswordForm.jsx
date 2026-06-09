import React, { useRef, useState } from 'react';
import { apiRequest } from '../../services/api';
import Swal from 'sweetalert2';
import Captcha from '../Common/Captcha';

export default function ForgotPasswordForm({ locale, onGoLogin, t }) {
    const [email, setEmail] = useState('');
    const [error, setError] = useState('');
    const [fieldErrors, setFieldErrors] = useState({});
    const [loading, setLoading] = useState(false);
    const captchaRef = useRef(null);
    const captchaEnabled = window.CAPTCHA_ENABLED !== false;

    const getFieldError = (field) => fieldErrors[field]?.[0] || '';

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setFieldErrors({});
        setLoading(true);

        const captchaToken = captchaEnabled ? captchaRef.current?.getResponse() : '';

        if (captchaEnabled && !captchaToken) {
            setError(t('auth.completeCaptcha'));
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
            const validationErrors = err.errors || {};
            const hasValidationErrors = Object.keys(validationErrors).length > 0;

            setFieldErrors(validationErrors);
            setError(hasValidationErrors ? '' : (err.message || t('common.error')));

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
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                        {t('auth.email')} <span className="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="email"
                        value={email}
                        onChange={(e) => {
                            setEmail(e.target.value);
                            setFieldErrors({
                                ...fieldErrors,
                                email: [],
                            });
                            setError('');
                        }}
                        className={`w-full rounded-lg border px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                            getFieldError('email') ? 'border-red-500' : 'border-gray-300'
                        }`}
                    />
                    {getFieldError('email') && (
                        <p className="mt-1 text-sm text-red-600">{getFieldError('email')}</p>
                    )}
                </div>

                {captchaEnabled && <Captcha ref={captchaRef} locale={locale} />}
                {error && <p className="text-sm text-red-600">{error}</p>}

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
