<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Zastita od pogadjanja lozinke, u dva sloja:
    // 1) isto korisnicko ime sa iste IP adrese: 5 pogresnih pokusaja, pa pauza od 1 minuta
    // 2) sve sa iste IP adrese: najvise 30 pogresnih pokusaja na sat
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;
    private const MAX_ATTEMPTS_PER_IP = 30;
    private const IP_DECAY_SECONDS = 3600;

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $userKey = $this->userThrottleKey($request);
        $ipKey = $this->ipThrottleKey($request);

        $this->ensureNotLockedOut($request, $userKey, $ipKey);

        // "Zapamti me": admin ostaje prijavljen na tom uredjaju dok se ne odjavi
        // (promena lozinke preko AdminSeeder-a ga odjavljuje svuda)
        if (Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::clear($userKey);
            RateLimiter::clear($ipKey);

            $request->session()->regenerate();

            // Vraca admina na stranicu koju je hteo da otvori pre prijave
            // (npr. link iz mejla ka rezervaciji u kalendaru), inace na kontrolnu tablu
            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($userKey, self::DECAY_SECONDS);
        RateLimiter::hit($ipKey, self::IP_DECAY_SECONDS);

        return back()->withErrors([
            'username' => __('messages.auth_failed'),
        ])->onlyInput('username', 'remember');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    // Dok traje blokada, lozinka se uopste ne proverava (ni ispravna)
    private function ensureNotLockedOut(Request $request, string $userKey, string $ipKey): void
    {
        $seconds = 0;

        if (RateLimiter::tooManyAttempts($userKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($userKey);
        }

        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_PER_IP)) {
            $seconds = max($seconds, RateLimiter::availableIn($ipKey));
        }

        if ($seconds === 0) {
            return;
        }

        Log::warning('Admin prijava je privremeno blokirana zbog previse pogresnih pokusaja (IP ' . $request->ip() . ').');

        throw ValidationException::withMessages([
            'username' => __('messages.auth_throttled', ['minutes' => max(1, (int) ceil($seconds / 60))]),
        ]);
    }

    private function userThrottleKey(Request $request): string
    {
        return 'admin-login:' . Str::transliterate(Str::lower((string) $request->input('username'))) . '|' . $request->ip();
    }

    private function ipThrottleKey(Request $request): string
    {
        return 'admin-login-ip:' . $request->ip();
    }
}
