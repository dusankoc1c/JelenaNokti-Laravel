<?php

namespace App\Support;

// Linkovi koji izlaze van sajta (u mejlovima) uvek se prave od APP_URL iz .env,
// a ne od adrese iz zahteva. Tako napadac ne moze laznim "Host" zaglavljem
// da podmetne svoj domen u link koji admin ili klijent dobije mejlom.
class PublicUrl
{
    public static function route(string $name, array $parameters = []): string
    {
        return self::base() . route($name, $parameters, false);
    }

    private static function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}
