<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Rute su vec iza auth middleware-a; ovo je dodatna zastita
        // ako bi neka admin ruta greskom ostala van te grupe.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('messages.category_name_required'),
            'name.max' => __('messages.category_name_max'),
            'parent_id.exists' => __('messages.category_invalid_parent'),
            'sort_order.integer' => __('messages.category_sort_order_invalid'),
            'sort_order.min' => __('messages.category_sort_order_invalid'),
        ];
    }
}
