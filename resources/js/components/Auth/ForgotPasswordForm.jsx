import React, { useEffect, useRef, useState } from 'react';
import { apiRequest, extractErrorMessages } from '../../services/api';
import Swal from 'sweetalert2';

export default function ForgotPasswordForm({ locale, onGoLogin, onGoResetPassword }) {
    const [email, setEmail] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const [errorDetails, setErrorDetails] = useState([]);
    const captchaRef = useRef(null);
    const captchaWidgetIdRef = useRef(null);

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

    const handleSubmit = async (e) => {
        e.preventDefault();
        setMessage('');
        setError('');
        setLoading(true);
        setErrorDetails([]);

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
            const response = await apiRequest(`/api/V1/${locale}/auth/forgot-password`, {
                method: 'POST',
                body: JSON.stringify({
                    email,
                    'g-recaptcha-response': captchaToken,
                }),
            });

            if (captchaWidgetIdRef.current !== null) {
                window.grecaptcha?.reset(captchaWidgetIdRef.current);
            }

            Swal.fire({
                title: locale === 'vi' ? 'Đã gửi yêu cầu!' : 'Request Sent!',
                html: locale === 'vi'
                    ? `Một liên kết đặt lại mật khẩu đã được gửi đến <strong>${email}</strong>.<br><br>Vui lòng kiểm tra email của bạn.`
                    : `A password reset link has been sent to <strong>${email}</strong>.<br><br>Please check your email.`,
                icon: 'success',
                confirmButtonText: locale === 'vi' ? 'Đã hiểu' : 'Got it',
                confirmButtonColor: '#3085d6',
            }).then(() => {
                onGoLogin(); // Quay lại trang login
            });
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
                Forgot Password
            </h2>


            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label className="mb-1 block text-sm font-medium text-gray-700">
                        Email
                    </label>

                    <input
                        type="email"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    />
                </div>

                <div ref={captchaRef} style={{ marginBottom: '16px' }}></div>

                <button
                    type="submit"
                    disabled={loading}
                    className="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-300"
                >
                    {loading ? 'Sending...' : 'Send Reset Link'}
                </button>
            </form>


            <hr className="my-5 border-gray-200" />

            <div className="flex gap-2">
                <button
                    onClick={onGoLogin}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    Back to Login
                </button>

                <button
                    onClick={() => onGoResetPassword('')}
                    className="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    Go to Reset Form
                </button>
            </div>
        </div>
    );
}
