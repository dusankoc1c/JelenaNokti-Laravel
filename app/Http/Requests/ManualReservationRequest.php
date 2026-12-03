<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ManualReservationRequest extends FormRequest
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
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'title' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'slot_count' => ['required', 'integer', 'min:1', 'max:26'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('messages.reservation_name_required'),
            'email.email' => __('messages.reservation_email_invalid'),
            'price.numeric' => __('messages.reservation_price_invalid'),
            'price.min' => __('messages.reservation_price_invalid'),
            'date.required' => __('messages.calendar_invalid_date'),
            'date.date_format' => __('messages.calendar_invalid_date'),
            'date.after_or_equal' => __('messages.calendar_past_date'),
            'start_time.required' => __('messages.calendar_invalid_time'),
            'start_time.date_format' => __('messages.calendar_invalid_time'),
            'slot_count.required' => __('messages.reservation_invalid_duration'),
            'slot_count.integer' => __('messages.reservation_invalid_duration'),
            'slot_count.min' => __('messages.reservation_invalid_duration'),
            'slot_count.max' => __('messages.reservation_invalid_duration'),
        ];
    }
}
