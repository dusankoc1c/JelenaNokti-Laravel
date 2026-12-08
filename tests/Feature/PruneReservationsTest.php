<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationSlot;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Politika privatnosti obecava brisanje podataka 12 meseci posle termina
class PruneReservationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(string $date): Reservation
    {
        $reservation = Reservation::create([
            'name' => 'Klijent ' . $date,
            'email' => 'klijent@example.com',
            'date' => $date,
            'start_time' => '14:00',
            'slot_count' => 1,
            'duration_minutes' => 30,
            'price' => 1500,
            'status' => 'confirmed',
            'source' => 'client',
        ]);

        $reservation->items()->create([
            'service_id' => null,
            'service_name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => 30,
        ]);

        ReservationSlot::create(['reservation_id' => $reservation->id, 'date' => $date, 'start_time' => '14:00']);

        return $reservation;
    }

    public function test_brise_samo_rezervacije_starije_od_12_meseci(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 8, 10, 0, 0));

        $old = $this->makeReservation('2025-12-07');
        $edge = $this->makeReservation('2025-12-08');
        $recent = $this->makeReservation('2026-06-01');

        $this->artisan('reservations:prune')
            ->expectsOutput('Obrisano starih rezervacija: 1')
            ->assertSuccessful();

        $this->assertDatabaseMissing('reservations', ['id' => $old->id]);
        $this->assertDatabaseMissing('reservation_items', ['reservation_id' => $old->id]);
        $this->assertDatabaseMissing('reservation_slots', ['reservation_id' => $old->id]);

        $this->assertDatabaseHas('reservations', ['id' => $edge->id]);
        $this->assertDatabaseHas('reservations', ['id' => $recent->id]);
        $this->assertDatabaseHas('reservation_items', ['reservation_id' => $recent->id]);
    }

    public function test_brisanje_je_zakazano_svakog_dana(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'reservations:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('15 3 * * *', $events->first()->expression);
    }
}
