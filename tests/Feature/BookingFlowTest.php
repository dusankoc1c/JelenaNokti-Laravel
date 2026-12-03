<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reservation;
use App\Models\Service;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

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
            'services.turnstile.site_key' => null,
            'services.turnstile.secret' => null,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));
    }

    private function makeService(int $durationMinutes): Service
    {
        $category = Category::create(['name' => 'Manikir', 'sort_order' => 0, 'is_active' => true]);

        return Service::create([
            'category_id' => $category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => $durationMinutes,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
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
    }

    public function test_uspesan_zahtev_se_upisuje_kao_na_cekanju(): void
    {
        $service = $this->makeService(60);   // 2 termina

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload());

        $response->assertOk();
        $response->assertJsonPath('redirect', route('booking.done'));

        $this->assertDatabaseHas('reservations', [
            'name' => 'Marija Jovanovic',
            'email' => 'marija@example.com',
            'contact_method' => 'whatsapp',
            'contact_value' => '+381641234567',
            'phone' => '+381641234567',
            'status' => 'pending',
            'source' => 'client',
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'slot_count' => 2,
        ]);
        $this->assertDatabaseHas('reservation_items', ['service_name' => 'Gel lak']);
        $this->assertDatabaseCount('reservation_slots', 2);

        // Zahtev ne istice sam od sebe
        $this->assertNull(Reservation::first()->expires_at);

        // Korpa je ispraznjena
        $response->assertSessionMissing('cart');
    }

    public function test_instagram_kontakt_se_cuva_bez_telefona(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload([
                'contact_method' => 'instagram',
                'contact_value' => '@Jeca_Nails',
            ]));

        $response->assertOk();

        $this->assertDatabaseHas('reservations', [
            'contact_method' => 'instagram',
            'contact_value' => 'jeca_nails',
            'phone' => null,
        ]);

        $this->assertSame('Instagram: @jeca_nails', Reservation::first()->contact_label);
    }

    public function test_izbor_kanala_je_obavezan(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['contact_method' => '']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['contact_method']);
    }

    public function test_nepoznat_kanal_se_odbija(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['contact_method' => 'telegram']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['contact_method']);
    }

    public function test_neispravan_telefon_se_odbija(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['contact_value' => '064']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['contact_value']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_neispravno_instagram_ime_se_odbija(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload([
                'contact_method' => 'instagram',
                'contact_value' => 'ja sam jeca',
            ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['contact_value']);
    }

    public function test_zauzet_termin_se_odbija(): void
    {
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        $second = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload([
                'email' => 'druga@example.com',
                'contact_value' => '065 555 5555',
            ]));

        $second->assertStatus(422);
        $second->assertJsonValidationErrors(['start_time']);
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_prazna_korpa_se_odbija(): void
    {
        $response = $this->postJson('/zakazivanje', $this->validPayload());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['cart']);
    }

    public function test_nepotpuni_podaci_se_odbijaju(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload([
                'name' => '',
                'email' => 'nije-email',
                'consent' => false,
            ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email', 'consent']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_link_u_imenu_se_odbija(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['name' => 'Kupite na http://spam.example']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_popunjena_zamka_za_botove_ne_upisuje_nista(): void
    {
        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['website' => 'http://spam.example']));

        // Botu izgleda kao uspeh, a u bazi nema nicega
        $response->assertOk();
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_neuspela_turnstile_provera_se_odbija(): void
    {
        config(['services.turnstile.site_key' => 'test-site-key', 'services.turnstile.secret' => 'test-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['cf-turnstile-response' => 'token']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['turnstile']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_isti_email_ne_moze_da_ima_previse_aktivnih_zahteva(): void
    {
        $dates = ['2026-10-21', '2026-10-22', '2026-10-23'];

        foreach ($dates as $date) {
            Reservation::create([
                'name' => 'Marija',
                'email' => 'marija@example.com',
                'contact_method' => 'sms',
                'contact_value' => '+38160000000',
                'date' => $date,
                'start_time' => '10:00',
                'slot_count' => 1,
                'duration_minutes' => 30,
                'status' => 'pending',
                'source' => 'client',
            ]);
        }

        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_isti_kontakt_sa_drugim_mejlom_se_takodje_ogranicava(): void
    {
        $dates = ['2026-10-21', '2026-10-22', '2026-10-23'];

        foreach ($dates as $date) {
            Reservation::create([
                'name' => 'Marija',
                'email' => 'prva@example.com',
                'contact_method' => 'viber',
                'contact_value' => '+381641234567',
                'date' => $date,
                'start_time' => '10:00',
                'slot_count' => 1,
                'duration_minutes' => 30,
                'status' => 'pending',
                'source' => 'client',
            ]);
        }

        $service = $this->makeService(60);

        // Isti broj (u drugom zapisu), ali drugi mejl
        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['email' => 'druga@example.com']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_zahtev_ostaje_u_kalendaru_i_posle_vise_dana(): void
    {
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        // Nedelju dana kasnije zahtev je i dalje na cekanju i drzi termine
        $this->travelTo(Carbon::create(2026, 10, 19, 11, 0, 0));

        $freeStarts = app(AvailabilityService::class)->getFreeStartTimes('2026-10-20', 2);

        $this->assertNotContains('14:00', $freeStarts);
        $this->assertDatabaseHas('reservations', ['status' => 'pending']);
        $this->assertDatabaseCount('reservation_slots', 2);
    }

    public function test_stranica_zahtev_primljen_bez_sesije_vodi_na_pocetnu(): void
    {
        $this->get('/zahtev-primljen')->assertRedirect(route('landing'));
    }
}
