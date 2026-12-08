<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Stranice greske su na srpskom, u izgledu sajta, i ne otkrivaju detalje greske
class ErrorPagesTest extends TestCase
{
    public function test_nepostojeca_stranica_ima_404_na_srpskom(): void
    {
        $this->get('/ova-stranica-ne-postoji')
            ->assertNotFound()
            ->assertSee('<html lang="sr">', false)
            ->assertSee('Ova stranica ne postoji')
            ->assertSee('Na početnu stranicu')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('Not Found');
    }

    public function test_greska_na_serveru_ne_otkriva_detalje(): void
    {
        config(['app.debug' => false]);

        Route::get('/test-greska', function () {
            throw new \RuntimeException('tajni detalj iz baze');
        });

        $this->get('/test-greska')
            ->assertStatus(500)
            ->assertSee('Nešto nije u redu')
            ->assertDontSee('tajni detalj iz baze')
            ->assertDontSee('RuntimeException');
    }

    public function test_previse_zahteva_ima_poruku_na_srpskom(): void
    {
        Route::get('/test-429', fn () => abort(429));

        $this->get('/test-429')
            ->assertStatus(429)
            ->assertSee('Previše pokušaja');
    }

    public function test_ostale_greske_koriste_zajednicku_stranicu(): void
    {
        Route::get('/test-410', fn () => abort(410));

        $this->get('/test-410')
            ->assertStatus(410)
            ->assertSee('410')
            ->assertSee('Ova adresa ne može da se otvori');
    }

    public function test_json_zahtev_dobija_json_a_ne_stranicu(): void
    {
        $this->getJson('/ova-stranica-ne-postoji')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
