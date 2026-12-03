<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Cloudflare Turnstile provera za formu zakazivanja.
// Kljucevi se citaju iz config/services.php (TURNSTILE_SITE_KEY i TURNSTILE_SECRET u .env).
class TurnstileService
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    // Cloudflare tokeni nisu duzi od ovoga; duzi tekst se odbija bez slanja
    private const MAX_TOKEN_LENGTH = 2048;

    // Ukljuceno samo kad su podesena oba kljuca. Tako forma i server uvek odlucuju isto:
    // widget se prikazuje tacno onda kad server trazi token.
    public function isEnabled(): bool
    {
        return $this->siteKeyValue() !== '' && $this->secretValue() !== '';
    }

    // Kljuc za widget na stranici korpe, ili null kad je provera iskljucena
    public function siteKey(): ?string
    {
        if (!$this->isEnabled()) {
            return null;
        }

        return $this->siteKeyValue();
    }

    public function verify(?string $token, ?string $ip): bool
    {
        if (!$this->isEnabled()) {
            $this->warnIfPartiallyConfigured();

            return true;
        }

        if ($token === null || $token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, [
                    'secret' => $this->secretValue(),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (\Exception $exception) {
            // Ako Cloudflare nije dostupan, zahtev se odbija (ne pusta se bez provere)
            Log::warning('Turnstile provera nije uspela: ' . $exception->getMessage());

            return false;
        }

        if (!$response->successful()) {
            return false;
        }

        return $response->json('success') === true;
    }

    // Samo jedan kljuc podesen: provera je iskljucena, a to je skoro sigurno greska u .env
    private function warnIfPartiallyConfigured(): void
    {
        if ($this->siteKeyValue() === '' && $this->secretValue() === '') {
            return;
        }

        Log::warning('Turnstile je iskljucen jer je podesen samo jedan kljuc. Podesiti i TURNSTILE_SITE_KEY i TURNSTILE_SECRET.');
    }

    private function siteKeyValue(): string
    {
        $value = config('services.turnstile.site_key');

        return is_string($value) ? trim($value) : '';
    }

    private function secretValue(): string
    {
        $value = config('services.turnstile.secret');

        return is_string($value) ? trim($value) : '';
    }
}
