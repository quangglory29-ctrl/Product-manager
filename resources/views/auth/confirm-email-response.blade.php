<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $success ? __('auth.email_confirmed') : __('Validation Failed') }}</title>

    <!-- Google Fonts: Inter & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #020617;
            --card-bg: rgba(30, 41, 59, 0.4);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --success-color: #10b981;
            --success-glow: rgba(16, 185, 129, 0.15);
            --error-color: #f43f5e;
            --error-glow: rgba(244, 63, 94, 0.15);
            --btn-bg: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            --btn-hover: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(185deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow: hidden;
            position: relative;
        }

        /* Abstract ambient light background blobs */
        .ambient-blob {
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            z-index: 1;
            pointer-events: none;
        }

        .blob-1 {
            top: -10%;
            left: -10%;
            background: #6366f1;
        }

        .blob-2 {
            bottom: -10%;
            right: -10%;
            background: var(--success-color);
        }

        /* Main Container */
        .container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            perspective: 1000px;
        }

        /* Card Styling with Premium Glassmorphism */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px 40px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3),
                        inset 0 1px 0 rgba(255, 255, 255, 0.1);
            animation: cardEntrance 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(30px);
        }

        @keyframes cardEntrance {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Dynamic Animated Icon Wrapper */
        .icon-wrapper {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            margin: 0 auto 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: pulseGlow 2.5s infinite;
        }

        .icon-wrapper.success {
            background: rgba(16, 185, 129, 0.1);
            border: 2px solid rgba(16, 185, 129, 0.3);
            box-shadow: 0 0 25px var(--success-glow);
            color: var(--success-color);
        }

        .icon-wrapper.error {
            background: rgba(244, 63, 94, 0.1);
            border: 2px solid rgba(244, 63, 94, 0.3);
            box-shadow: 0 0 25px var(--error-glow);
            color: var(--error-color);
        }

        /* SVG checkmark animation */
        .checkmark-svg, .error-svg {
            width: 48px;
            height: 48px;
            stroke-width: 3.5;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
            stroke: currentColor;
        }

        .checkmark-path {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: drawCheckmark 0.6s 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .error-path-1, .error-path-2 {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: drawCheckmark 0.5s 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .error-path-2 {
            animation-delay: 0.45s;
        }

        @keyframes drawCheckmark {
            to {
                stroke-dashoffset: 0;
            }
        }

        @keyframes pulseGlow {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.04);
            }
        }

        /* Content elements */
        h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 26px;
            line-height: 1.3;
            margin-bottom: 16px;
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .message {
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-secondary);
            margin-bottom: 40px;
            padding: 0 10px;
        }

        /* Interactive Premium Button */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 16px 32px;
            background: var(--btn-bg);
            border: none;
            border-radius: 14px;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.2);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        .btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.6s;
        }

        .btn:hover::after {
            left: 100%;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.35);
        }

        .btn:active {
            transform: translateY(0);
        }

        /* Footer info */
        .footer {
            margin-top: 32px;
            font-size: 13px;
            color: rgba(148, 163, 184, 0.5);
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <!-- Background lights -->
    <div class="ambient-blob blob-1"></div>
    <div class="ambient-blob blob-2"></div>

    <div class="container">
        <div class="card">
            @if($success)
                <!-- Animated Success Checkmark -->
                <div class="icon-wrapper success">
                    <svg class="checkmark-svg" viewBox="0 0 52 52">
                        <path class="checkmark-path" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>

                <h1>{{ app()->getLocale() === 'vi' ? 'Xác Nhận Thành Công!' : 'Verification Success!' }}</h1>
                <p class="message">
                    {{ $message ?? (app()->getLocale() === 'vi' ? 'Tài khoản của bạn đã được xác thực thành công. Bạn hiện có thể đăng nhập vào hệ thống.' : 'Your email has been verified successfully. You can now log into the application.') }}
                </p>
                <a href="/" class="btn">
                    {{ app()->getLocale() === 'vi' ? 'Quay Lại Trang Chủ' : 'Go to Homepage' }}
                </a>
            @else
                <!-- Animated Error Cross -->
                <div class="icon-wrapper error">
                    <svg class="error-svg" viewBox="0 0 52 52">
                        <path class="error-path-1" d="M16 16l20 20"/>
                        <path class="error-path-2" d="M36 16L16 36"/>
                    </svg>
                </div>

                <h1>{{ app()->getLocale() === 'vi' ? 'Xác Nhận Thất Bại' : 'Verification Failed' }}</h1>
                <p class="message">
                    {{ $message ?? (app()->getLocale() === 'vi' ? 'Đường dẫn xác thực không hợp lệ hoặc đã hết hạn. Vui lòng kiểm tra lại.' : 'The verification link is invalid or has expired. Please check again.') }}
                </p>
                <a href="/" class="btn" style="background: rgba(255, 255, 255, 0.08); color: var(--text-primary); box-shadow: none; border: 1px solid var(--card-border);">
                    {{ app()->getLocale() === 'vi' ? 'Quay Lại Trang Chủ' : 'Go to Homepage' }}
                </a>
            @endif

            <div class="footer">
                &copy; {{ date('Y') }} Project Manager. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>
