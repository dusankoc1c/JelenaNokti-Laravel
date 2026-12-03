<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Services\AvailabilityService;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Sve rute u ovom testu su admin rute
        $this->actingAsAdmin();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon.min_notice_hours' => 12,
            'salon.max_days_ahead' => 60,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));
    }

    // Zahtev klijenta na cekanju, utorak 20. oktobar, 14:00 - 15:00 (2 termina)
    private function makePendingReservation($price = 1500, string $status = 'pending'): Reservation
    {
        $reservation = Reservation::create([
            'name' => 'Marija Jovanovic',
            'phone' => '+381641234567',
            'email' => 'marija@example.com',
            'contact_method' => 'whatsapp',
            'contact_value' => '+381641234567',
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'slot_count' => 2,
            'duration_minutes' => 60,
            'price' => $price,
            'status' => $status,
            'source' => 'client',
        ]);

        $reservation->items()->create([
            'service_id' => null,
            'service_name' => 'Gel lak',
            'options_text' => 'Duzina: duga',
            'price' => $price,
            'duration_minutes' => 60,
        ]);

        // Samo aktivne rezervacije drze termine (otkazane ih nemaju)
        if (in_array($status, ['pending', 'confirmed'], true)) {
            foreach (['14:00', '14:30'] as $time) {
                ReservationSlot::create([
                    'reservation_id' => $reservation->id,
                    'date' => '2026-10-20',
                    'start_time' => $time,
                ]);
            }
        }

        return $reservation;
    }

    public function test_odobravanje_potvrdjuje_zahtev_i_drzi_termine(): void
    {
        $reservation = $this->makePendingReservation(1500);

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve');

        $response->assertOk();

        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertSame('1500.00', $reservation->fresh()->price);
        $this->assertDatabaseCount('reservation_slots', 2);
    }

    public function test_usluga_na_upit_moze_da_se_odobri_bez_cene(): void
    {
        $reservation = $this->makePendingReservation(null);

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve', ['price' => null]);

        $response->assertOk();
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertNull($reservation->fresh()->price);
    }

    public function test_usluga_na_upit_se_odobrava_sa_cenom(): void
    {
        $reservation = $this->makePendingReservation(null);

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve', ['price' => 2500]);

        $response->assertOk();
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertSame('2500.00', $reservation->fresh()->price);
    }

    public function test_cena_ne_sme_da_bude_negativna(): void
    {
        $reservation = $this->makePendingReservation(null);

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve', ['price' => -100]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['price']);
        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_vec_potvrdjen_zahtev_se_ne_odobrava_ponovo(): void
    {
        $reservation = $this->makePendingReservation(1500, 'confirmed');

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['reservation']);
    }

    public function test_otkazan_zahtev_se_ne_odobrava(): void
    {
        $reservation = $this->makePendingReservation(1500, 'cancelled');

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/approve');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['reservation']);
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_uklanjanje_oslobadja_termine_i_cuva_zapis(): void
    {
        $reservation = $this->makePendingReservation(1500);

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/reject');

        $response->assertOk();

        $fresh = $reservation->fresh();

        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('admin', $fresh->cancelled_by);
        $this->assertNotNull($fresh->cancelled_at);

        // Termini su slobodni, a zapis i stavke ostaju u bazi
        $this->assertDatabaseCount('reservation_slots', 0);
        $this->assertDatabaseCount('reservation_items', 1);

        $freeStarts = app(AvailabilityService::class)->getFreeStartTimes('2026-10-20', 2);
        $this->assertContains('14:00', $freeStarts);
    }

    public function test_potvrdjen_termin_ne_moze_da_se_ukloni(): void
    {
        $reservation = $this->makePendingReservation(1500, 'confirmed');

        $response = $this->postJson('/admin/reservations/' . $reservation->id . '/reject');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['reservation']);
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertDatabaseCount('reservation_slots', 2);
    }

    public function test_uklonjen_zahtev_se_ne_vidi_u_kalendaru(): void
    {
        $reservation = $this->makePendingReservation(1500);
        $calendarService = app(CalendarService::class);
        $weekStart = $calendarService->getWeekStart('2026-10-20');

        // Utorak je drugi dan nedelje (indeks 1)
        $before = $calendarService->getWeek($weekStart);
        $this->assertCount(1, $before[1]['reservations']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject')->assertOk();

        $after = $calendarService->getWeek($weekStart);
        $this->assertCount(0, $after[1]['reservations']);
    }

    public function test_kalendar_trazi_cenu_samo_za_zahtev_na_upit(): void
    {
        $this->makePendingReservation(null);
        $calendarService = app(CalendarService::class);
        $weekStart = $calendarService->getWeekStart('2026-10-20');

        $payload = $calendarService->getWeek($weekStart)[1]['reservations'][0]['payload'];

        $this->assertTrue($payload['needs_price']);
        $this->assertSame('Na upit', $payload['price_label']);
        $this->assertSame('WhatsApp: +381641234567', $payload['contact_label']);
        $this->assertStringContainsString('Gel lak (Duzina: duga)', $payload['items_text']);
    }

    public function test_link_otvara_samo_aktivnu_rezervaciju(): void
    {
        $active = $this->makePendingReservation(1500);
        $cancelled = $this->makePendingReservation(1500, 'cancelled');
        $calendarService = app(CalendarService::class);

        $found = $calendarService->findActiveReservation((string) $active->id);

        $this->assertNotNull($found);
        $this->assertSame($active->id, $found->id);

        $this->assertNull($calendarService->findActiveReservation((string) $cancelled->id));
        $this->assertNull($calendarService->findActiveReservation('abc'));
        $this->assertNull($calendarService->findActiveReservation('1 OR 1=1'));
        $this->assertNull($calendarService->findActiveReservation(null));
        $this->assertNull($calendarService->findActiveReservation(['1']));
    }
}
