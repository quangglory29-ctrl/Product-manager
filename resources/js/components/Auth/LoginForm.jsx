import React, { useRef, useState } from 'react';
import { apiRequest } from '../../services/api';
import Captcha from '../Common/Captcha';

export default function LoginForm({ locale, onLoginSuccess, onGoRegister, onGoForgotPassword, t }) {
    const [form, setForm] = useState({
        email: '',
        password: '',
    });

    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [fieldErrors, setFieldErrors] = useState({});
    const [loading, setLoading] = useState(false);
    const captchaRef = useRef(null);
    const captchaEnabled = window.CAPTCHA_ENABLED !== false;

    const getFieldError = (field) => fieldErrors[field]?.[0] || '';

    const handleChange = (e) => {
        setForm({
            ...form,
            [e.target.name]: e.target.value,
        });
        setFieldErrors({
            ...fieldErrors,
            [e.target.name]: [],
        });
        setError('');
    };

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
            const response = await apiRequest(`/api/${locale}/auth/login`, {
                method: 'POST',
                body: JSON.stringify({
                    email: form.email,
                    password: form.password,
                    'g-recaptcha-response': captchaToken,
                }),
            });

            localStorage.setItem('auth_token', response?.data?.token || '');
            captchaRef.current?.reset();
            await onLoginSuccess();
        } catch (err) {
            const apiFieldErrors = err.errors || {};
            if (Object.keys(apiFieldErrors).length) {
                setFieldErrors(apiFieldErrors);
                setError('');
            } else {
                setFieldErrors({
                    password: [err.message || t('common.error')],
                });
                setError('');
            }
            captchaRef.current?.reset();
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto mt-10 w-full max-w-sm rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 className="mb-5 text-center text-2xl font-semibold text-gray-800">
                {t('auth.loginTitle')}
            </h2>

            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                        {t('auth.email')} <span className="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="email"
                        value={form.email}
                        onChange={handleChange}
                        className={`w-full rounded-lg border px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                            getFieldError('email') ? 'border-red-500' : 'border-gray-300'
                        }`}
                    />
                    {getFieldError('email') && (
                        <p className="mt-1 text-sm text-red-600">{getFieldError('email')}</p>
                    )}
                </div>

                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                        {t('auth.password')} <span className="text-red-500">*</span>
                    </label>

                    <div className="relative">
                        <input
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={form.password}
                            onChange={handleChange}
                            className={`w-full rounded-lg border pl-3 pr-10 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                                getFieldError('password') ? 'border-red-500' : 'border-gray-300'
                            }`}
                        />

                        <button
                            type="button"
                            onClick={() => setShowPassword(!showPassword)}
                            className="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                            title={showPassword ? 'Hide password' : 'Show password'}
                        >
                            <i className={`fas ${showPassword ? 'fa-eye-slash' : 'fa-eye'}`}></i>
                        </button>
                    </div>
                    {getFieldError('password') && (
                        <p className="mt-1 text-sm text-red-600">{getFieldError('password')}</p>
                    )}
                </div>
                {captchaEnabled && <Captcha ref={captchaRef} locale={locale} />}
                {error && <p className="text-sm text-red-600">{error}</p>}

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? t('auth.loggingIn') : t('auth.loginButton')}
                </button>
            </form>

            <hr className="my-5 border-gray-200" />

            <div className="flex gap-2">
                <button
                    onClick={onGoRegister}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    {t('auth.goToRegister')}
                </button>

                <button
                    onClick={onGoForgotPassword}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    {t('auth.forgotPassword')}
                </button>
            </div>
        </div>
    );
}
