<?php

return [
    'login_success' => 'Login success.',
    'logout_success' => 'Logout success.',
    'register_success' => 'Register success. Please check your email.',
    'email_confirmed' => 'Email confirmed successfully.',
    'password_reset_success' => 'Password reset successfully.',
    'reset_link_sent' => 'If the email exists, a reset link has been sent.',
    'user_retrieved' => 'Current user retrieved successfully.',
    'endpoints' => [
        'register' => 'Register endpoint is available. Submit a POST request to register.',
    ],
    'errors' => [
        'invalid_credentials' => 'Email or password is invalid.',
        'email_not_verified' => 'Please verify your email before logging in.',
        'token_required' => 'Token is required.',
        'token_not_found' => 'Token does not exist.',
        'token_used' => 'Token has already been used.',
        'token_expired' => 'Token has expired.',
        'email_not_exists' => 'The email does not exist in the system.',
        'recaptcha_required' => 'reCAPTCHA is required.',
        'recaptcha_invalid' => 'Invalid reCAPTCHA response.',
    ],
    'attributes' => [
        'token' => 'token',
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
    ],
    'validation' => [
        'token_required' => 'Please provide the reset password token.',
        'email_required' => 'Please enter your email.',
        'email_invalid' => 'Please enter a valid email address.',
        'password_confirmation_required' => 'Please enter password confirmation.',
        'password_required' => 'Please enter a new password.',
        'password_confirmed' => 'The password confirmation does not match.',
        'password_min' => 'The new password must be at least :min characters.',
        'password_mixed' => 'The new password must contain at least one uppercase and one lowercase letter.',
        'password_numbers' => 'The new password must contain at least one number.',
    ],
];
