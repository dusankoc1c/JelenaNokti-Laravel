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

    public function test_klijent_dobija_poruku_a_ne_kljuc(): void
    {
        $messages = require lang_path('sr/messages.php');

        // Prazna korpa: kalendar termina vraca poruku iz lang/sr/messages.php
        $this->getJson('/korpa/termini?month=2026-10')
            ->assertStatus(422)
            ->assertJsonPath('message', $messages['booking_cart_empty']);
    }
}
