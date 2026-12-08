<?php

namespace App\Http\Requests;

use App\Helpers\ContactHelper;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $method = $this->input('contact_method');
        $value = $this->input('contact_value');
        $email = $this->input('email');

        if (is_string($method) && is_string($value)) {
            if (in_array($method, Reservation::PHONE_CONTACT_METHODS, true)) {
                $this->merge(['contact_value' => ContactHelper::normalizePhone($value)]);
            }

            if ($method === 'instagram') {
                $this->merge(['contact_value' => ContactHelper::normalizeInstagram($value)]);
            }
        }

        if (is_string($email)) {
            $this->merge(['email' => strtolower(trim($email))]);
        }
    }

    public function rules(): array
    {
        $method = $this->input('contact_method');

        $contactRules = ['bail', 'required', 'string', 'max:100'];

        if (in_array($method, Reservation::PHONE_CONTACT_METHODS, true)) {
            $contactRules[] = function ($attribute, $value, $fail) {
                if (!ContactHelper::isValidPhone($value)) {
                    $fail(__('messages.booking_contact_phone_invalid'));
                }
            };
        }

        if ($method === 'instagram') {
            $contactRules[] = function ($attribute, $value, $fail) {
                if (!ContactHelper::isValidInstagram($value)) {
                    $fail(__('messages.booking_contact_instagram_invalid'));
                }
            };
        }

        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            // Bez linkova i bez nevidljivih kontrolnih znakova (npr. novi red u imenu)
            'name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:/(https?:|www\.|@|[\x00-\x1F\x7F])/i'],
            'contact_method' => ['required', Rule::in(Reservation::CONTACT_METHODS)],
            'contact_value' => $contactRules,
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
            'contact_method.required' => __('messages.booking_contact_method_required'),
            'contact_method.in' => __('messages.booking_contact_method_required'),
            'contact_value.required' => __('messages.booking_contact_value_required'),
            'contact_value.max' => __('messages.booking_contact_value_required'),
            'email.required' => __('messages.booking_email_required'),
            'email.email' => __('messages.booking_email_invalid'),
            'email.max' => __('messages.booking_email_invalid'),
            'note.max' => __('messages.booking_note_invalid'),
            'note.not_regex' => __('messages.booking_note_invalid'),
            'consent.accepted' => __('messages.booking_consent_required'),
        ];
    }
}
