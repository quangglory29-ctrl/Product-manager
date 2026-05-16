<?php

return [
    'login_success' => 'Đăng nhập thành công.',
    'logout_success' => 'Đăng xuất thành công.',
    'register_success' => 'Đăng ký thành công. Vui lòng kiểm tra email của bạn.',
    'email_confirmed' => 'Xác nhận email thành công.',
    'password_reset_success' => 'Đặt lại mật khẩu thành công.',
    'reset_link_sent' => 'Nếu email tồn tại, một liên kết đặt lại mật khẩu đã được gửi.',
    'user_retrieved' => 'Lấy thông tin người dùng hiện tại thành công.',
    'endpoints' => [
        'register' => 'Endpoint đăng ký đã sẵn sàng. Gửi yêu cầu POST để đăng ký.',
    ],
    'errors' => [
        'invalid_credentials' => 'Email hoặc mật khẩu không chính xác.',
        'email_not_verified' => 'Vui lòng xác thực email trước khi đăng nhập.',
        'token_required' => 'Token là bắt buộc.',
        'token_not_found' => 'Token không tồn tại.',
        'token_used' => 'Token đã được sử dụng.',
        'token_expired' => 'Token đã hết hạn.',
        'email_not_exists' => 'Tài khoản không tồn tại trong hệ thống.',
        'recaptcha_required' => 'reCAPTCHA là bắt buộc.',
        'recaptcha_invalid' => 'Phản hồi reCAPTCHA không hợp lệ.',
    ],
    'attributes' => [
        'token' => 'token',
        'email' => 'email',
        'password' => 'mật khẩu',
        'password_confirmation' => 'xác nhận mật khẩu',
    ],
    'validation' => [
        'token_required' => 'Vui lòng cung cấp token đặt lại mật khẩu.',
        'email_required' => 'Vui lòng nhập email.',
        'email_invalid' => 'Email không đúng định dạng.',
        'password_confirmation_required' => 'Vui lòng nhập xác nhận mật khẩu.',
        'password_required' => 'Vui lòng nhập mật khẩu mới.',
        'password_confirmed' => 'Mật khẩu xác nhận không khớp.',
        'password_min' => 'Mật khẩu mới phải có ít nhất :min ký tự.',
        'password_mixed' => 'Mật khẩu mới phải có ít nhất một chữ hoa và một chữ thường.',
        'password_numbers' => 'Mật khẩu mới phải có ít nhất một chữ số.',
    ],
];
