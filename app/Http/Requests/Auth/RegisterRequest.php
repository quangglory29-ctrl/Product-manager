<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
            ],

            // Tạm thời nullable để test BE trước
            // Sau này làm Google captcha thật thì đổi thành required
            'g-recaptcha-response' => config('captcha.enabled', true)
                ? ['required', 'captcha']
                : ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => __('auth.validation.register_first_name_required'),
            'last_name.required' => __('auth.validation.register_last_name_required'),
            'email.required' => __('auth.validation.register_email_required'),
            'email.email' => __('auth.validation.register_email_invalid'),
            'email.unique' => __('auth.validation.register_email_unique'),
            'password.required' => __('auth.validation.register_password_required'),
            'password.min' => __('auth.validation.register_password_min'),
            'password.confirmed' => __('auth.validation.register_password_confirmed'),
            'password.regex' => __('auth.validation.register_password_regex'),
            'g-recaptcha-response.required' => __('auth.errors.recaptcha_required'),
            'g-recaptcha-response.captcha' => __('auth.errors.recaptcha_invalid'),
        ];
    }
}
