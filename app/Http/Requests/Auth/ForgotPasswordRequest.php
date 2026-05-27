<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'g-recaptcha-response' => app()->environment('testing')
                ? ['nullable']
                : ['required', 'captcha'],
        ];
    }

    public function messages(): array
    {
        return [
            'g-recaptcha-response.required' => __('auth.errors.recaptcha_required'),
            'g-recaptcha-response.captcha' => __('auth.errors.recaptcha_invalid'),
        ];
    }
}
