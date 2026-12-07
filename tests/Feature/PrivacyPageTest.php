<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret' => null,
        ]);
    }

    public function test_stranica_je_javna_i_na_srpskom(): void
    {
        $this->get('/politika-privatnosti')
            ->assertOk()
            ->assertSee('Politika privatnosti')
            ->assertSee(config('salon_contact.name'))
            ->assertSee('12 meseci')
            ->assertSee('poverenik.rs', false);
    }

    public function test_ne_prikazuje_mejl_admina(): void
    {
        config(['salon_contact.admin_email' => 'vlasnik@example.com']);

        $this->get('/politika-privatnosti')->assertDontSee('vlasnik@example.com');
    }

    public function test_cloudflare_se_pominje_samo_kad_je_zastita_ukljucena(): void
    {
        $this->get('/politika-privatnosti')->assertDontSee('Cloudflare');

        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret' => 'test-secret',
        ]);

        $this->get('/politika-privatnosti')->assertSee('Cloudflare');
    }

    public function test_link_je_u_podnozju_sajta(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="' . route('privacy') . '"', false);
    }

    public function test_link_je_pored_saglasnosti_u_formi_za_zakazivanje(): void
    {
        $category = Category::create(['name' => 'Manikir', 'sort_order' => 0, 'is_active' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => 60,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->withSession(['cart' => [$service->id => []]])
            ->get('/korpa')
            ->assertOk()
            ->assertSeeInOrder(['id="booking-consent"', 'href="' . route('privacy') . '" target="_blank"'], false);
    }
}
