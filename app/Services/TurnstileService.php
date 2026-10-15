<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    // Bez tajnog kljuca provera je iskljucena (dozvoljeno samo za razvoj)
    public function isEnabled(): bool
    {
        $secret = config('services.turnstile.secret');

        return $secret !== null && $secret !== '';
    }

    public function verify(?string $token, ?string $ip): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        if ($token === null || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (\Exception $exception) {
            Log::warning('Turnstile provera nije uspela: ' . $exception->getMessage());

            return false;
        }

        if (!$response->successful()) {
            return false;
        }

        return (bool) $response->json('success');
    }
}
