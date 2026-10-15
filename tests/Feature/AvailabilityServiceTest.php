<?php

namespace Tests\Feature;

use App\Models\BlockedSlot;
use App\Models\ClosedDay;
use App\Models\Reservation;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $availabilityService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon.min_notice_hours' => 12,
            'salon.max_days_ahead' => 60,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));

        $this->availabilityService = app(AvailabilityService::class);
    }

    // Pravi potvrdjenu rucnu rezervaciju (i njene redove u reservation_slots)
    private function makeReservation(string $date, string $startTime, int $slotCount): Reservation
    {
        return app(ReservationService::class)->createManual([
            'name' => 'Test Klijent',
            'date' => $date,
            'start_time' => $startTime,
            'slot_count' => $slotCount,
        ]);
    }

    public function test_trajanje_se_zaokruzuje_naviše_na_termine(): void
    {
        $this->assertSame(1, $this->availabilityService->getSlotCountForMinutes(1));
        $this->assertSame(1, $this->availabilityService->getSlotCountForMinutes(30));
        $this->assertSame(2, $this->availabilityService->getSlotCountForMinutes(31));
        $this->assertSame(3, $this->availabilityService->getSlotCountForMinutes(90));
        $this->assertSame(4, $this->availabilityService->getSlotCountForMinutes(100));
    }

    public function test_prazan_dan_ima_sve_pocetke_za_jedan_termin(): void
    {
        $freeStarts = $this->availabilityService->getFreeStartTimes('2026-10-20', 1);

        $this->assertCount(26, $freeStarts);
        $this->assertSame('09:00', $freeStarts[0]);
        $this->assertSame('21:30', $freeStarts[25]);
    }

    public function test_duzi_termin_ne_moze_da_zavrsi_posle_zatvaranja(): void
    {
        // 90 minuta = 3 termina, poslednji pocetak je 20:30 (zavrsava se u 22:00)
        $freeStarts = $this->availabilityService->getFreeStartTimes('2026-10-20', 3);

        $this->assertCount(24, $freeStarts);
        $this->assertSame('20:30', $freeStarts[23]);
    }

    public function test_zatvoren_dan_nema_termina(): void
    {
        ClosedDay::create(['date' => '2026-10-20']);

        $this->assertSame([], $this->availabilityService->getFreeStartTimes('2026-10-20', 1));
    }

    public function test_zatvoren_termin_blokira_sve_pocetke_koji_ga_pokrivaju(): void
    {
        BlockedSlot::create(['date' => '2026-10-20', 'start_time' => '12:00']);

        // Trajanje 2 termina: pocetak 11:30 pokriva 11:30 i 12:00, pocetak 12:00 pokriva 12:00 i 12:30
        $freeStarts = $this->availabilityService->getFreeStartTimes('2026-10-20', 2);

        $this->assertNotContains('11:30', $freeStarts);
        $this->assertNotContains('12:00', $freeStarts);
        $this->assertContains('11:00', $freeStarts);
        $this->assertContains('12:30', $freeStarts);
    }

    public function test_rezervacija_blokira_termine(): void
    {
        $this->makeReservation('2026-10-20', '14:00', 3);   // zauzima 14:00, 14:30, 15:00

        $oneSlot = $this->availabilityService->getFreeStartTimes('2026-10-20', 1);

        $this->assertNotContains('14:00', $oneSlot);
        $this->assertNotContains('14:30', $oneSlot);
        $this->assertNotContains('15:00', $oneSlot);
        $this->assertContains('13:30', $oneSlot);
        $this->assertContains('15:30', $oneSlot);

        // Dva termina: pocetak 13:30 bi se preklopio sa 14:00
        $twoSlots = $this->availabilityService->getFreeStartTimes('2026-10-20', 2);

        $this->assertNotContains('13:30', $twoSlots);
        $this->assertContains('13:00', $twoSlots);
    }

    public function test_otkazana_rezervacija_oslobadja_termine(): void
    {
        $reservation = $this->makeReservation('2026-10-20', '14:00', 2);

        $this->assertNotContains('14:00', $this->availabilityService->getFreeStartTimes('2026-10-20', 1));

        app(ReservationService::class)->cancel($reservation, 'admin', null);

        $this->assertContains('14:00', $this->availabilityService->getFreeStartTimes('2026-10-20', 1));
    }

    public function test_prosli_dani_nisu_dostupni(): void
    {
        $this->assertSame([], $this->availabilityService->getFreeStartTimes('2026-10-10', 1));
    }

    public function test_danas_nema_termina_ako_do_zatvaranja_nema_dovoljno_unapred(): void
    {
        // Sada je 10:00, najraniji pocetak je 22:00, a poslednji termin pocinje u 21:30
        $this->assertSame([], $this->availabilityService->getFreeStartTimes('2026-10-14', 1));

        // Sutra su svi termini dozvoljeni (najraniji pocetak je danas u 22:00)
        $this->assertCount(26, $this->availabilityService->getFreeStartTimes('2026-10-15', 1));
    }

    public function test_najraniji_pocetak_zavisi_od_trenutnog_vremena(): void
    {
        // Sada je 08:00, najraniji pocetak je 20:00
        $this->travelTo(Carbon::create(2026, 10, 14, 8, 0, 0));

        $this->assertSame(
            ['20:00', '20:30', '21:00', '21:30'],
            $this->availabilityService->getFreeStartTimes('2026-10-14', 1)
        );
    }

    public function test_ne_moze_dalje_od_maksimalnog_broja_dana(): void
    {
        // 14. oktobar + 60 dana = 13. decembar (jos moze), 14. decembar (vise ne)
        $this->assertCount(26, $this->availabilityService->getFreeStartTimes('2026-12-13', 1));
        $this->assertSame([], $this->availabilityService->getFreeStartTimes('2026-12-14', 1));
    }

    public function test_provera_jednog_pocetka(): void
    {
        BlockedSlot::create(['date' => '2026-10-20', 'start_time' => '12:00']);

        $this->assertTrue($this->availabilityService->isStartAvailable('2026-10-20', '11:00', 1));
        $this->assertFalse($this->availabilityService->isStartAvailable('2026-10-20', '12:00', 1));
        $this->assertFalse($this->availabilityService->isStartAvailable('2026-10-20', '08:00', 1));
    }

    public function test_opseg_vraca_ceo_niz_dana(): void
    {
        $days = $this->availabilityService->getFreeStartTimesForRange('2026-10-19', '2026-10-25', 1);

        $this->assertCount(7, $days);
        $this->assertArrayHasKey('2026-10-19', $days);
        $this->assertArrayHasKey('2026-10-25', $days);
    }
}
