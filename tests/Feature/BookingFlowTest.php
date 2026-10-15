<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reservation;
use App\Models\Service;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingFlowTest extends TestCase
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
            'salon.pending_hold_hours' => 24,
            'salon.max_active_per_contact' => 3,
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
            'phone' => '064 123 4567',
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
            'status' => 'pending',
            'source' => 'client',
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'slot_count' => 2,
        ]);
        $this->assertDatabaseHas('reservation_items', ['service_name' => 'Gel lak']);
        $this->assertDatabaseCount('reservation_slots', 2);

        $reservation = Reservation::first();
        $this->assertTrue($reservation->expires_at->equalTo(Carbon::now()->addHours(24)));

        // Korpa je ispraznjena
        $response->assertSessionMissing('cart');
    }

    public function test_zauzet_termin_se_odbija(): void
    {
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        $second = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['email' => 'druga@example.com', 'phone' => '065 555 5555']));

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
        config(['services.turnstile.secret' => 'test-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $service = $this->makeService(60);

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload(['cf-turnstile-response' => 'token']));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['turnstile']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_isti_kontakt_ne_moze_da_ima_previse_aktivnih_zahteva(): void
    {
        $dates = ['2026-10-21', '2026-10-22', '2026-10-23'];

        foreach ($dates as $date) {
            Reservation::create([
                'name' => 'Marija',
                'phone' => '111111',
                'email' => 'marija@example.com',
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

    public function test_istekao_zahtev_oslobadja_termin(): void
    {
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        $this->travelTo(Carbon::create(2026, 10, 15, 11, 0, 0));

        $freeStarts = app(AvailabilityService::class)->getFreeStartTimes('2026-10-20', 2);

        $this->assertContains('14:00', $freeStarts);
        $this->assertDatabaseHas('reservations', ['status' => 'expired']);
        $this->assertDatabaseCount('reservation_slots', 0);
    }

    public function test_stranica_zahtev_primljen_bez_sesije_vodi_na_pocetnu(): void
    {
        $this->get('/zahtev-primljen')->assertRedirect(route('landing'));
    }
}
