<?php

namespace App\Http\Requests\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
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
    public function rules()
    {
        return [
            'name' => 'required|string',
            'code' => 'required|string|unique:products,code',
            'price' => 'required|numeric',
            'color' => 'required|string',
            'currency' => 'required|string',
            'image' => 'nullable|image',
            'description' => 'nullable|string',
        ];
    }
}
