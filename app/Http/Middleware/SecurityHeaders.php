<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Bezbednosna zaglavlja za svaki odgovor sajta
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        // Browser ne pogadja tip fajla (npr. slika se ne izvrsava kao skripta)
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Sajt (narocito admin) ne moze da se ubaci u tudji <iframe> i tako prevari klik
        $headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Drugi sajtovi vide samo domen, ne celu adresu (npr. ?reservation=ID)
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Sajtu ne trebaju kamera, mikrofon ni lokacija
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Osnovna pravila: bez ubacivanja u tudje stranice, bez <base> i <object> trikova,
        // forme se salju samo na ovaj sajt. Skripte i stilovi se ovde ne ogranicavaju.
        if (!$headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }

        // Preko HTTPS-a: browser naredne godine otvara sajt samo preko HTTPS-a
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
