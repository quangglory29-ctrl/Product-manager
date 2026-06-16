<?php

namespace App\Http\Requests\Social;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasBody = filled($this->input('body'));
            $hasImage = $this->hasFile('image');

            if (! $hasBody && ! $hasImage) {
                $validator->errors()->add('body', 'Please enter a message or upload an image.');
            }

            if ($hasBody && $hasImage) {
                $validator->errors()->add('image', 'Please send text or one photo, not both.');
            }
        });
    }
}