<?php

namespace Tests\Feature;

use Tests\TestCase;

// Svi tekstovi su u lang/sr. Ako aplikacija nije na srpskom, umesto poruka se prikazuju kljucevi.
class LocaleTest extends TestCase
{
    public function test_aplikacija_je_na_srpskom(): void
    {
        $this->assertSame('sr', app()->getLocale(), 'APP_LOCALE (u .env) mora biti "sr".');
        $this->assertNotSame('messages.booking_cart_empty', __('messages.booking_cart_empty'));
    }

    // Hvata greske u kucanju kljuca (npr. "crategory_created"), zbog kojih korisnik vidi kljuc umesto poruke
    public function test_svaki_kljuc_poruke_iz_koda_postoji_u_prevodu(): void
    {
        $defined = require lang_path('sr/messages.php');
        $files = array_merge(
            glob(app_path('{,*/,*/*/,*/*/*/}*.php'), GLOB_BRACE),
            glob(resource_path('views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE)
        );

        $missing = [];

        foreach ($files as $file) {
            preg_match_all('/messages\.([a-z0-9_]+)/', file_get_contents($file), $matches);

            foreach ($matches[1] as $key) {
                if (!array_key_exists($key, $defined)) {
                    $missing[] = $key . ' (' . basename($file) . ')';
                }
            }
        }

        $this->assertNotEmpty($files);
        $this->assertSame([], $missing, 'Kljucevi kojih nema u lang/sr/messages.php');
    }

    public function test_klijent_dobija_poruku_a_ne_kljuc(): void
    {
        $messages = require lang_path('sr/messages.php');

        // Prazna korpa: kalendar termina vraca poruku iz lang/sr/messages.php
        $this->getJson('/korpa/termini?month=2026-10')
            ->assertStatus(422)
            ->assertJsonPath('message', $messages['booking_cart_empty']);
    }
}
