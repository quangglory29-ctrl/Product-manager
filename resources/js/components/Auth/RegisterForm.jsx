import React, { useEffect, useRef, useState } from 'react';
import { apiRequest, extractErrorMessages } from '../../services/api';
import Swal from 'sweetalert2';

export default function RegisterForm({ locale, onGoLogin }) {

    const [errorDetails, setErrorDetails] = useState([]);
    const captchaRef = useRef(null);
    const captchaWidgetIdRef = useRef(null);

    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmPassword, setShowConfirmPassword] = useState(false);
    const [error, setError] = useState('');
    const [message, setMessage] = useState('');
    const [loading, setLoading] = useState(false);
    const [fieldErrors, setFieldErrors] = useState({});

    const [form, setForm] = useState({
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });


    useEffect(() => {
        let timerId;

        const renderCaptcha = () => {
            if (!captchaRef.current || captchaWidgetIdRef.current !== null) return;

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
            if (timerId) window.clearTimeout(timerId);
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
        setMessage('');
        setLoading(true);

        const captchaToken =
            captchaWidgetIdRef.current !== null
                ? window.grecaptcha?.getResponse(captchaWidgetIdRef.current)
                : '';

        if (!captchaToken) {
            Swal.fire('Lỗi', 'Please complete captcha.', 'error');
            setLoading(false);
            return;
        }

        try {
            const response = await apiRequest(`/api/${locale}/auth/register`, {
                method: 'POST',
                body: JSON.stringify({
                    ...form,
                    'g-recaptcha-response': captchaToken,
                }),
            });

            if (captchaWidgetIdRef.current !== null) {
                window.grecaptcha?.reset(captchaWidgetIdRef.current);
            }

            Swal.fire({
                title: locale === 'vi' ? 'Đăng ký thành công!' : 'Registration Successful!',
                html: locale === 'vi' 
                    ? `Chúng tôi đã gửi một email xác nhận đến địa chỉ <strong>${form.email}</strong>.<br><br>Vui lòng kiểm tra hộp thư (và cả mục Spam) để kích hoạt tài khoản của bạn.`
                    : `We have sent a verification email to <strong>${form.email}</strong>.<br><br>Please check your inbox (and Spam folder) to activate your account.`,
                icon: 'success',
                confirmButtonText: locale === 'vi' ? 'Đã hiểu' : 'Got it',
                confirmButtonColor: '#3085d6',
            }).then(() => {
                onGoLogin(); // Chuyển về trang login sau khi đăng ký thành công
            });
        } catch (err) {
            const messages = extractErrorMessages(err);
            Swal.fire({
                title: 'Lỗi',
                html: messages.join('<br>'),
                icon: 'error'
            });

            setFieldErrors(err.errors || {});
            if (captchaWidgetIdRef.current !== null) {
                window.grecaptcha?.reset(captchaWidgetIdRef.current);
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto mt-10 w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 className="mb-5 text-center text-2xl font-semibold text-gray-800">
                Register
            </h2>


            <form onSubmit={handleSubmit} className="space-y-4">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-gray-700">
                            First Name <span className="text-red-500">*</span>
                        </label>
                        <input
                            name="first_name"
                            value={form.first_name}
                            onChange={handleChange}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-gray-700">
                            Last Name <span className="text-red-500">*</span>
                        </label>
                        <input
                            name="last_name"
                            value={form.last_name}
                            onChange={handleChange}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>
                </div>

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

                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        Confirm Password <span className="text-red-500">*</span>
                    </label>

                    <div className="flex gap-2">
                        <input
                            type={showConfirmPassword ? 'text' : 'password'}
                            name="password_confirmation"
                            value={form.password_confirmation}
                            onChange={handleChange}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />

                        <button
                            type="button"
                            onClick={() =>
                                setShowConfirmPassword(!showConfirmPassword)
                            }
                            className="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-100"
                            title={showConfirmPassword ? 'Hide password' : 'Show password'}
                        >
                            <i className={`fas ${showConfirmPassword ? 'fa-eye-slash' : 'fa-eye'}`}></i>
                        </button>
                    </div>
                </div>

                <div ref={captchaRef} style={{ marginBottom: '16px' }}></div>
                {fieldErrors.password_confirmation?.[0] && (
                    <p className="mt-1 text-sm text-red-600">
                        {fieldErrors.password_confirmation[0]}
                    </p>
                )}

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? 'Registering...' : 'Register'}
                </button>

                <div ref={captchaRef} style={{ marginBottom: '16px' }}></div>

            </form>

            <hr className="my-5 border-gray-200" />

            <button
                onClick={onGoLogin}
                className="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
            >
                Back to Login
            </button>
        </div>
    );
}
