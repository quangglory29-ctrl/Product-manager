<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password_confirmation' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => __('auth.validation.token_required'),
            'email.required' => __('auth.validation.email_required'),
            'email.email' => __('auth.validation.email_invalid'),
            'password_confirmation.required' => __('auth.validation.password_confirmation_required'),
            'password.required' => __('auth.validation.password_required'),
            'password.confirmed' => __('auth.validation.password_confirmed'),
            'password.min' => __('auth.validation.password_min'),
            'password.mixed' => __('auth.validation.password_mixed'),
            'password.numbers' => __('auth.validation.password_numbers'),
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => __('auth.attributes.token'),
            'email' => __('auth.attributes.email'),
            'password' => __('auth.attributes.password'),
            'password_confirmation' => __('auth.attributes.password_confirmation'),
        ];
    }
}
