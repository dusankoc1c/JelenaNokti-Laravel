<?php

namespace App\Helpers;

class ContactHelper
{

    public static function normalizePhone(string $input): string
    {
        $trimmed = trim($input);

        if (!preg_match('/^[0-9+()\/\-\s.]+$/', $trimmed)) {
            return $trimmed;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);

        if ($digits === '') {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '+')) {
            return '+' . $digits;
        }

        if (str_starts_with($digits, '00')) {
            return '+' . substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return '+381' . substr($digits, 1);
        }

        if (str_starts_with($digits, '381')) {
            return '+' . $digits;
        }

        return '+381' . $digits;
    }

    public static function isValidPhone(string $value): bool
    {
        if (str_starts_with($value, '+381')) {
            return preg_match('/^\+381[1-9]\d{7,8}$/', $value) === 1;
        }

        return preg_match('/^\+[1-9]\d{7,14}$/', $value) === 1;
    }

    public static function normalizeInstagram(string $input): string
    {
        $value = trim($input);

        $value = preg_replace('#^(https?://)?(www\.)?instagram\.com/#i', '', $value);

        $parts = preg_split('/[?#\/]/', $value);
        $value = $parts[0];

        $value = ltrim($value, '@');

        return strtolower($value);
    }

    public static function isValidInstagram(string $value): bool
    {
        return preg_match('/^[a-z0-9._]{1,30}$/', $value) === 1;
    }
}
