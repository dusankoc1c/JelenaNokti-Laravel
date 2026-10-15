<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:/(https?:|www\.|@)/i'],
            'phone' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[0-9+()\/\-\s.]+$/'],
            'email' => ['required', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:500', 'not_regex:/(https?:|www\.)/i'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => __('messages.booking_date_invalid'),
            'date.date_format' => __('messages.booking_date_invalid'),
            'start_time.required' => __('messages.booking_date_invalid'),
            'start_time.date_format' => __('messages.booking_date_invalid'),
            'name.required' => __('messages.booking_name_required'),
            'name.min' => __('messages.booking_name_invalid'),
            'name.max' => __('messages.booking_name_invalid'),
            'name.not_regex' => __('messages.booking_name_invalid'),
            'phone.required' => __('messages.booking_phone_required'),
            'phone.min' => __('messages.booking_phone_invalid'),
            'phone.max' => __('messages.booking_phone_invalid'),
            'phone.regex' => __('messages.booking_phone_invalid'),
            'email.required' => __('messages.booking_email_required'),
            'email.email' => __('messages.booking_email_invalid'),
            'email.max' => __('messages.booking_email_invalid'),
            'note.max' => __('messages.booking_note_invalid'),
            'note.not_regex' => __('messages.booking_note_invalid'),
            'consent.accepted' => __('messages.booking_consent_required'),
        ];
    }
}
