import React, { useRef, useState } from 'react';
import { apiRequest } from '../../services/api';
import Swal from 'sweetalert2';
import Captcha from '../Common/Captcha';

export default function RegisterForm({ locale, onGoLogin, t }) {
    const captchaRef = useRef(null);
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmPassword, setShowConfirmPassword] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const [fieldErrors, setFieldErrors] = useState({});

    const [form, setForm] = useState({
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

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

        if (form.password.length < 8) {
            setFieldErrors({
                password: [t('common.passwordLength')],
            });
            return;
        }

        setLoading(true);
        const captchaToken = captchaRef.current?.getResponse();

        if (!captchaToken) {
            setError(t('auth.completeCaptcha'));
            setLoading(false);
            return;
        }

        try {
            await apiRequest(`/api/${locale}/auth/register`, {
                method: 'POST',
                body: JSON.stringify({
                    ...form,
                    'g-recaptcha-response': captchaToken,
                }),
            });

            captchaRef.current?.reset();

            Swal.fire({
                title: t('auth.registerSuccessTitle'),
                html: t('auth.registerSuccessText', { email: form.email }),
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
        <div className="mx-auto mt-10 w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 className="mb-5 text-center text-2xl font-semibold text-gray-800">
                {t('auth.registerTitle')}
            </h2>

            <form onSubmit={handleSubmit} className="space-y-4">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">
                            {t('profile.firstName')} <span className="text-red-500">*</span>
                        </label>
                        <input
                            name="first_name"
                            value={form.first_name}
                            onChange={handleChange}
                            className={`w-full rounded-lg border px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                                getFieldError('first_name') ? 'border-red-500' : 'border-gray-300'
                            }`}
                        />
                        {getFieldError('first_name') && (
                            <p className="mt-1 text-sm text-red-600">{getFieldError('first_name')}</p>
                        )}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">
                            {t('profile.lastName')} <span className="text-red-500">*</span>
                        </label>
                        <input
                            name="last_name"
                            value={form.last_name}
                            onChange={handleChange}
                            className={`w-full rounded-lg border px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                                getFieldError('last_name') ? 'border-red-500' : 'border-gray-300'
                            }`}
                        />
                        {getFieldError('last_name') && (
                            <p className="mt-1 text-sm text-red-600">{getFieldError('last_name')}</p>
                        )}
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        {t('auth.email')} <span className="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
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
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        {t('auth.password')} <span className="text-red-500">*</span>
                    </label>

                    <div className="relative">
                        <input
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={form.password}
                            onChange={handleChange}
                            minLength={8}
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

                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        {t('auth.confirmPassword')} <span className="text-red-500">*</span>
                    </label>

                    <div className="relative">
                        <input
                            type={showConfirmPassword ? 'text' : 'password'}
                            name="password_confirmation"
                            value={form.password_confirmation}
                            onChange={handleChange}
                            minLength={8}
                            className={`w-full rounded-lg border pl-3 pr-10 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 ${
                                getFieldError('password_confirmation') ? 'border-red-500' : 'border-gray-300'
                            }`}
                        />

                        <button
                            type="button"
                            onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                            className="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                            title={showConfirmPassword ? 'Hide password' : 'Show password'}
                        >
                            <i className={`fas ${showConfirmPassword ? 'fa-eye-slash' : 'fa-eye'}`}></i>
                        </button>
                    </div>
                    {getFieldError('password_confirmation') && (
                        <p className="mt-1 text-sm text-red-600">{getFieldError('password_confirmation')}</p>
                    )}
                </div>

                <Captcha ref={captchaRef} locale={locale} />
                {error && <p className="text-sm text-red-600">{error}</p>}

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? t('auth.registering') : t('auth.registerButton')}
                </button>
            </form>

            <hr className="my-5 border-gray-200" />

            <button
                onClick={onGoLogin}
                className="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
            >
                {t('auth.goToLogin')}
            </button>
        </div>
    );
}
