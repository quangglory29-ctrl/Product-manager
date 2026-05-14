import React, { useEffect, useRef, useState } from 'react';
import { apiRequest, extractErrorMessages } from '../../services/api';
import Swal from 'sweetalert2';

export default function LoginForm({ locale, onLoginSuccess, onGoRegister, onGoForgotPassword }) {
    const [form, setForm] = useState({
        email: '',
        password: '',
    });

    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [errorDetails, setErrorDetails] = useState([]);
    const [success, setSuccess] = useState('');
    const [loading, setLoading] = useState(false);
    const captchaRef = useRef(null);
    const captchaWidgetIdRef = useRef(null);

    useEffect(() => {
        let timerId;

        const renderCaptcha = () => {
            if (!captchaRef.current || captchaWidgetIdRef.current !== null) {
                return;
            }

            if (!window.grecaptcha || !window.NOCAPTCHA_SITEKEY) {
                timerId = window.setTimeout(renderCaptcha, 300);
                return;
            }

            captchaWidgetIdRef.current = window.grecaptcha.render(captchaRef.current, {
                sitekey: window.NOCAPTCHA_SITEKEY,
            });
        };

        renderCaptcha();

        return () => {
            if (timerId) {
                window.clearTimeout(timerId);
            }
        };
    }, []);

    const handleChange = (e) => {
        setForm({
            ...form,
            [e.target.name]: e.target.value,
        });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setErrorDetails([]);
        setSuccess('');
        setLoading(true);

        const captchaToken = captchaWidgetIdRef.current !== null
            ? window.grecaptcha?.getResponse(captchaWidgetIdRef.current)
            : '';

        if (!captchaToken) {
            Swal.fire('Lỗi', 'Please complete captcha.', 'error');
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

            if (captchaWidgetIdRef.current !== null) {
                window.grecaptcha?.reset(captchaWidgetIdRef.current);
            }

            Swal.fire({
                title: 'Thành công',
                text: 'Đăng nhập thành công!',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });

            await onLoginSuccess();
        } catch (err) {
            const messages = extractErrorMessages(err);
            Swal.fire({
                title: 'Lỗi',
                html: messages.join('<br>'),
                icon: 'error'
            });
            if (captchaWidgetIdRef.current !== null) {
                window.grecaptcha?.reset(captchaWidgetIdRef.current);
            }
        } finally {
            setLoading(false);
        }
    };


    return (
        <div className="mx-auto mt-10 w-full max-w-sm rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 className="mb-5 text-center text-2xl font-semibold text-gray-800">
                Login
            </h2>


            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        Email <span className="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
                        name="email"
                        value={form.email}
                        onChange={handleChange}
                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    />
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        Password <span className="text-red-500">*</span>
                    </label>

                    <div className="flex gap-2">
                        <input
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={form.password}
                            onChange={handleChange}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />

                        <button
                            type="button"
                            onClick={() => setShowPassword(!showPassword)}
                            className="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-100"
                            title={showPassword ? 'Hide password' : 'Show password'}
                        >
                            <i className={`fas ${showPassword ? 'fa-eye-slash' : 'fa-eye'}`}></i>
                        </button>
                    </div>
                </div>
                <div ref={captchaRef} style={{ marginBottom: '16px' }}></div>

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? 'Logging in...' : 'Login'}
                </button>
            </form>

            <hr className="my-5 border-gray-200" />

            <div className="flex gap-2">
                <button
                    onClick={onGoRegister}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    Go to Register
                </button>

                <button
                    onClick={onGoForgotPassword}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    Forgot Password
                </button>
            </div>
        </div>
    );
}
