<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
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
            'current_password.required' => __('profile.current_password_required'),
            'current_password.current_password' => __('profile.current_password_invalid'),
            'password.required' => __('profile.new_password_required'),
            'password.confirmed' => __('profile.new_password_confirmed'),
            'password.min' => __('profile.new_password_min'),
            'password.mixed' => __('profile.new_password_mixed'),
            'password.numbers' => __('profile.new_password_numbers'),
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => __('profile.current_password_label'),
            'password' => __('profile.new_password_label'),
            'password_confirmation' => __('profile.new_password_confirmation_label'),
        ];
    }
}
