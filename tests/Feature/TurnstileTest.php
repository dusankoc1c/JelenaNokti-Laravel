<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Cloudflare Turnstile na formi za zakazivanje
class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon.min_notice_hours' => 12,
            'salon.max_days_ahead' => 60,
            'salon.max_active_per_contact' => 3,
            'salon_contact.admin_email' => 'admin@example.com',
            'services.turnstile.site_key' => null,
            'services.turnstile.secret' => null,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));

        $category = Category::create(['name' => 'Manikir', 'sort_order' => 0, 'is_active' => true]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => 60,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function enableTurnstile(): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret' => 'test-secret',
        ]);
    }

    private function sendBooking(array $overrides = [])
    {
        $payload = array_merge([
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'name' => 'Marija Jovanovic',
            'contact_method' => 'whatsapp',
            'contact_value' => '064 123 4567',
            'email' => 'marija@example.com',
            'note' => '',
            'consent' => true,
            'website' => '',
        ], $overrides);

        return $this
            ->withSession(['cart' => [$this->service->id => []]])
            ->postJson('/zakazivanje', $payload);
    }

    // Originalni bug: kljucevi iz .env nisu stizali do services.turnstile, pa je provera uvek bila iskljucena
    public function test_kljucevi_iz_env_stizu_u_services_config(): void
    {
        $variables = ['TURNSTILE_SITE_KEY' => 'env-site-key', 'TURNSTILE_SECRET' => 'env-secret'];

        foreach ($variables as $name => $value) {
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }

        try {
            $services = require config_path('services.php');
        } finally {
            foreach (array_keys($variables) as $name) {
                unset($_ENV[$name], $_SERVER[$name]);
            }
        }

        $this->assertSame('env-site-key', $services['turnstile']['site_key']);
        $this->assertSame('env-secret', $services['turnstile']['secret']);
    }

    public function test_ukljucen_turnstile_prikazuje_widget_u_korpi(): void
    {
        $this->enableTurnstile();

        $this->withSession(['cart' => [$this->service->id => []]])
            ->get('/korpa')
            ->assertOk()
            ->assertSee('data-sitekey="test-site-key"', false)
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
    }

    public function test_iskljucen_turnstile_ne_prikazuje_widget(): void
    {
        $this->withSession(['cart' => [$this->service->id => []]])
            ->get('/korpa')
            ->assertOk()
            ->assertDontSee('cf-turnstile', false)
            ->assertDontSee('challenges.cloudflare.com', false);
    }

    public function test_ispravan_token_propusta_zahtev_i_salje_tajni_kljuc(): void
    {
        $this->enableTurnstile();
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);

        $this->sendBooking(['cf-turnstile-response' => 'dobar-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('booking.done'));

        $this->assertDatabaseCount('reservations', 1);

        Http::assertSent(function (Request $request) {
            return $request->url() === self::VERIFY_URL
                && $request['secret'] === 'test-secret'
                && $request['response'] === 'dobar-token';
        });
    }

    public function test_bez_tokena_zahtev_se_odbija_bez_poziva_ka_cloudflare(): void
    {
        $this->enableTurnstile();
        Http::fake();

        $this->sendBooking()
            ->assertStatus(422)
            ->assertJsonValidationErrors(['turnstile']);

        $this->assertDatabaseCount('reservations', 0);
        Http::assertNothingSent();
    }

    public function test_odbijen_token_ne_upisuje_zahtev(): void
    {
        $this->enableTurnstile();
        Http::fake([self::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->sendBooking(['cf-turnstile-response' => 'los-token'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['turnstile']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_nedostupan_cloudflare_odbija_zahtev(): void
    {
        $this->enableTurnstile();
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $this->sendBooking(['cf-turnstile-response' => 'token'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['turnstile']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_predugacak_token_se_odbija_bez_poziva_ka_cloudflare(): void
    {
        $this->enableTurnstile();
        Http::fake();

        $this->sendBooking(['cf-turnstile-response' => str_repeat('a', 2049)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['turnstile']);

        Http::assertNothingSent();
    }

    public function test_bez_kljuceva_provera_je_iskljucena(): void
    {
        Http::fake();

        $this->sendBooking()->assertOk();

        $this->assertDatabaseCount('reservations', 1);
        Http::assertNothingSent();
    }

    public function test_samo_jedan_kljuc_iskljucuje_proveru_i_upisuje_upozorenje(): void
    {
        // Bez kljuca za widget klijent ne bi mogao da posalje token, pa se provera ne trazi
        config(['services.turnstile.secret' => 'test-secret']);
        Http::fake();
        Log::spy();

        $this->sendBooking()->assertOk();

        $this->assertDatabaseCount('reservations', 1);
        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message) => str_contains($message, 'Turnstile'))
            ->once();
    }
}
