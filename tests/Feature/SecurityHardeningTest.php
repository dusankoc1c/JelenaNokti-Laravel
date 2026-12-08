<?php

namespace Tests\Feature;

use App\Mail\NewReservationRequestMail;
use App\Models\Category;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon.min_notice_hours' => 12,
            'salon.max_days_ahead' => 60,
            'salon.max_active_per_contact' => 3,
            'services.turnstile.site_key' => null,
            'services.turnstile.secret' => null,
            'salon_contact.admin_email' => 'admin@example.com',
            'app.url' => 'https://nailsbyjeca.example',
        ]);

        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));
    }

    private function makeService(): Service
    {
        $category = Category::create(['name' => 'Manikir', 'sort_order' => 0, 'is_active' => true]);

        return Service::create([
            'category_id' => $category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => 60,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'name' => 'Marija Jovanovic',
            'contact_method' => 'whatsapp',
            'contact_value' => '064 123 4567',
            'email' => 'marija@example.com',
            'consent' => true,
            'website' => '',
        ], $overrides);
    }

    // ----- Zaglavlja -----
    public function test_stranice_imaju_bezbednosna_zaglavlja(): void
    {
        foreach (['/', '/admin/login', '/politika-privatnosti'] as $url) {
            $this->get($url)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }
    }

    public function test_hsts_samo_preko_https(): void
    {
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    // ----- Linkovi u mejlu -----
    public function test_link_u_mejlu_adminu_ne_moze_da_se_podmetne_preko_host_zaglavlja(): void
    {
        Mail::fake();
        $service = $this->makeService();

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('http://napadac.example/zakazivanje', $this->bookingPayload())
            ->assertOk();

        Mail::assertSent(NewReservationRequestMail::class, function (NewReservationRequestMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'https://nailsbyjeca.example/admin/calendar?reservation=')
                && !str_contains($html, 'napadac.example');
        });
    }

    // ----- Unos sa forme -----
    public function test_ime_sa_novim_redom_se_odbija(): void
    {
        Mail::fake();
        $service = $this->makeService();

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->bookingPayload(['name' => "Marija\nBcc: drugi@example.com"]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('reservations', 0);
        Mail::assertNothingSent();
    }

    public function test_korpa_odbija_preveliki_broj_opcija(): void
    {
        $service = $this->makeService();

        $this->postJson('/korpa', ['service_id' => $service->id, 'options' => range(1, 21)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('options');
    }

    public function test_korpa_ima_ogranicenje_broja_zahteva(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/korpa/stanje')->assertOk();
        }

        $this->getJson('/korpa/stanje')->assertStatus(429);
    }

    // ----- Stranica 419 -----
    public function test_dugme_nazad_na_strani_419_ne_vodi_na_drugi_sajt(): void
    {
        Route::get('/test-419', fn () => abort(419));

        $this->get('/test-419', ['Referer' => 'https://napadac.example/lazna-prijava'])
            ->assertStatus(419)
            ->assertDontSee('napadac.example');
    }

    // ----- Zavisnosti -----
    public function test_razvojni_alati_nisu_u_produkcionim_zavisnostima(): void
    {
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);

        $this->assertArrayNotHasKey('laravel/boost', $composer['require']);
        $this->assertArrayHasKey('laravel/boost', $composer['require-dev']);
    }
}
