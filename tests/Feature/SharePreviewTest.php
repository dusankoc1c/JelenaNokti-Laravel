<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Ikonica sajta i pregled linka kad se sajt podeli (Instagram, WhatsApp, Viber)
class SharePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_pocetna_ima_pregled_linka(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Nails By Jeca - manikir, pedikir i dizajn noktiju">', false)
            ->assertSee('<meta property="og:image" content="' . asset('images/og-image.jpg') . '">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:locale" content="sr_RS">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_naslov_stranice_se_ne_escapuje_dvaput(): void
    {
        $this->get('/politika-privatnosti')
            ->assertOk()
            ->assertSee('<title>Politika privatnosti - Nails By Jeca</title>', false)
            ->assertSee('<meta property="og:title" content="Politika privatnosti - Nails By Jeca">', false);
    }

    public function test_ikonica_je_na_svim_delovima_sajta(): void
    {
        foreach (['/', '/admin/login', '/ova-stranica-ne-postoji'] as $url) {
            $this->get($url)
                ->assertSee('<link rel="icon" href="' . asset('favicon.ico') . '"', false)
                ->assertSee('<link rel="apple-touch-icon" href="' . asset('apple-touch-icon.png') . '">', false);
        }

        foreach (['favicon.ico', 'apple-touch-icon.png', 'icon-192.png', 'images/og-image.jpg'] as $file) {
            $this->assertGreaterThan(1000, filesize(public_path($file)), $file);
        }
    }
}
