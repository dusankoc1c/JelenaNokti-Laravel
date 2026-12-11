<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Rute su vec iza auth middleware-a; ovo je dodatna zastita
        // ako bi neka admin ruta greskom ostala van te grupe.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $priceRules = ['nullable', 'numeric', 'min:0', 'max:9999999'];

        if (!$this->boolean('price_on_request')) {
            $priceRules = ['required', 'numeric', 'min:0', 'max:9999999'];
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_on_request' => ['nullable', 'boolean'],
            'price' => $priceRules,
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_image' => ['nullable', 'boolean'],

            'option_groups' => ['nullable', 'array'],
            'option_groups.*.name' => ['required', 'string', 'max:100'],
            'option_groups.*.is_required' => ['nullable', 'boolean'],
            'option_groups.*.options' => ['required', 'array', 'min:1'],
            'option_groups.*.options.*.name' => ['required', 'string', 'max:100'],
            'option_groups.*.options.*.price_delta' => ['nullable', 'numeric', 'min:-9999999', 'max:9999999'],
            'option_groups.*.options.*.duration_delta' => ['nullable', 'integer', 'min:-600', 'max:600'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('messages.service_name_required'),
            'name.max' => __('messages.service_name_max'),
            'category_id.required' => __('messages.service_category_required'),
            'category_id.exists' => __('messages.service_category_required'),
            'price.required' => __('messages.service_price_required'),
            'price.numeric' => __('messages.service_price_invalid'),
            'price.min' => __('messages.service_price_invalid'),
            'price.max' => __('messages.service_price_invalid'),
            'duration_minutes.required' => __('messages.service_duration_required'),
            'duration_minutes.integer' => __('messages.service_duration_invalid'),
            'duration_minutes.min' => __('messages.service_duration_invalid'),
            'duration_minutes.max' => __('messages.service_duration_invalid'),
            'image.image' => __('messages.service_image_invalid'),
            'image.mimes' => __('messages.service_image_invalid'),
            'image.max' => __('messages.service_image_invalid'),
            'image.uploaded' => __('messages.service_image_upload_failed'),
            'option_groups.*.name.required' => __('messages.service_group_name_required'),
            'option_groups.*.options.required' => __('messages.service_group_options_required'),
            'option_groups.*.options.min' => __('messages.service_group_options_required'),
            'option_groups.*.options.*.name.required' => __('messages.service_option_name_required'),
            'option_groups.*.options.*.price_delta.numeric' => __('messages.service_option_number_invalid'),
            'option_groups.*.options.*.duration_delta.integer' => __('messages.service_option_number_invalid'),
        ];
    }
}
