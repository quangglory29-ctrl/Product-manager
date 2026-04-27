<?php

namespace App\Http\Requests\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'code' =>  [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'code')->ignore($this->route('product')->id),
            ],
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'color' => 'required|string|max:50',
            'currency' => [
                'required',
                 Rule::in(['EUR', 'USD', 'VND']),
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,svg',
                'max:2048', // Max size in kilobytes (2MB)
            ],
        ];
    }
}
