<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'brand_id' => [$required, 'integer', 'exists:brands,id'],
            'name' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => [$required, 'integer', 'min:1', 'max:100000000'],
            'image' => ['nullable', 'string', 'max:255', 'regex:/^[\w\-]+\.(jpe?g|png|webp)$/i'],
            'is_active' => ['sometimes', 'boolean'],
            // stock chỉ được đặt khi tạo mới; sau đó chỉ đổi qua endpoint điều chỉnh tồn kho.
            ...($this->isMethod('POST') ? ['stock' => ['required', 'integer', 'min:0', 'max:100000']] : []),
        ];
    }
}
