<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationSlot;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Admin pocetna: zahtevi za potvrdu i potvrdjeni termini za narednih 7 dana
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsAdmin();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));
    }

    private function makeReservation(array $overrides = [], ?array $items = null): Reservation
    {
        $reservation = Reservation::create(array_merge([
            'name' => 'Marija Jovanovic',
            'phone' => '+381641234567',
            'email' => 'marija@example.com',
            'contact_method' => 'viber',
            'contact_value' => '+381641234567',
            'date' => '2026-10-15',
            'start_time' => '14:00',
            'slot_count' => 2,
            'duration_minutes' => 60,
            'price' => 1500,
            'status' => 'pending',
            'source' => 'client',
        ], $overrides));

        $items = $items ?? [['service_name' => 'Gel lak', 'options_text' => 'Duzina: duga', 'price' => 1500]];

        foreach ($items as $item) {
            $reservation->items()->create(array_merge(['service_id' => null, 'duration_minutes' => 60], $item));
        }

        if (in_array($reservation->status, ['pending', 'confirmed'], true)) {
            ReservationSlot::create([
                'reservation_id' => $reservation->id,
                'date' => $reservation->date,
                'start_time' => $reservation->start_time,
            ]);
        }

        return $reservation;
    }

    public function test_prikazuje_zahteve_na_cekanju_najblizi_prvi(): void
    {
        $this->makeReservation(['name' => 'Kasnija Klijentkinja', 'date' => '2026-10-20']);
        $this->makeReservation(['name' => 'Ranija Klijentkinja', 'date' => '2026-10-15', 'start_time' => '16:00']);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Ranija Klijentkinja', 'Kasnija Klijentkinja'])
            ->assertSee('Sutra')
            ->assertSee('16:00 – 17:00')
            ->assertSee('Gel lak')
            ->assertSee('Duzina: duga')
            ->assertSee('data-action="approve"', false)
            ->assertSee('data-action="reject-start"', false);
    }

    public function test_dugmad_za_kontakt_otvaraju_izabrani_kanal(): void
    {
        $this->makeReservation(['name' => 'Viber Klijent', 'contact_method' => 'viber', 'contact_value' => '+381641234567']);
        $this->makeReservation(['name' => 'Whatsapp Klijent', 'contact_method' => 'whatsapp', 'contact_value' => '+381601112223', 'phone' => '+381601112223', 'start_time' => '15:00']);
        $this->makeReservation(['name' => 'Insta Klijent', 'contact_method' => 'instagram', 'contact_value' => 'ana.nails', 'phone' => null, 'start_time' => '16:00']);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('href="viber://chat?number=%2B381641234567"', false)
            ->assertSee('href="tel:+381641234567"', false)
            ->assertSee('href="https://wa.me/381601112223"', false)
            ->assertSee('href="https://www.instagram.com/ana.nails/"', false)
            ->assertSee('href="mailto:marija@example.com"', false);
    }

    public function test_polje_za_cenu_samo_kad_je_cena_na_upit(): void
    {
        $this->makeReservation(['name' => 'Sa Cenom']);

        $this->get('/admin/dashboard')->assertDontSee('data-price', false);

        $this->makeReservation(['name' => 'Na Upit', 'price' => null, 'start_time' => '16:00'], [
            ['service_name' => 'Nail art', 'options_text' => null, 'price' => null],
        ]);

        $this->get('/admin/dashboard')
            ->assertSee('Na upit')
            ->assertSee('data-price', false);
    }

    public function test_zahtev_ciji_je_termin_prosao_moze_samo_da_se_ukloni(): void
    {
        $this->makeReservation(['name' => 'Stari Zahtev', 'date' => '2026-10-13']);

        $response = $this->get('/admin/dashboard')->assertOk();

        $response->assertSee('Termin je prošao')
            ->assertSee('Ukloni zahtev')
            ->assertDontSee('data-action="approve"', false);
    }

    public function test_potvrdjeni_termini_svi_naredni_hronoloski(): void
    {
        $this->makeReservation(['name' => 'Danasnja', 'status' => 'confirmed', 'date' => '2026-10-14', 'start_time' => '18:00']);
        $this->makeReservation(['name' => 'Za Mesec Dana', 'status' => 'confirmed', 'date' => '2026-11-14']);
        $this->makeReservation(['name' => 'Sutrasnja', 'status' => 'confirmed', 'date' => '2026-10-15']);
        $this->makeReservation(['name' => 'Za Sedam Dana', 'status' => 'confirmed', 'date' => '2026-10-21']);
        $this->makeReservation(['name' => 'Jucerasnja', 'status' => 'confirmed', 'date' => '2026-10-13']);
        $this->makeReservation(['name' => 'Otkazana', 'status' => 'cancelled', 'date' => '2026-10-15', 'start_time' => '16:00']);
        $this->makeReservation(['name' => 'Odbijena', 'status' => 'rejected', 'date' => '2026-10-15', 'start_time' => '17:00']);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Danasnja', 'Sutrasnja', 'Za Sedam Dana', 'Za Mesec Dana'])
            ->assertDontSee('Jucerasnja')
            ->assertDontSee('Otkazana')
            ->assertDontSee('Odbijena')
            ->assertDontSee('data-action="agenda-more"', false)
            ->assertSee('data-action="cancel-start"', false);
    }

    public function test_prikazuje_se_pet_termina_a_ostali_na_pogledaj_jos(): void
    {
        foreach (range(15, 21) as $day) {
            $this->makeReservation(['name' => 'Klijent ' . $day, 'status' => 'confirmed', 'date' => '2026-10-' . $day]);
        }

        $html = $this->get('/admin/dashboard')->assertOk()->getContent();

        // 7 termina: prvih 5 vidljivo, 2 skrivena, dugme kaze koliko je ostalo
        $this->assertSame(7, substr_count($html, 'data-agenda-item'));
        $this->assertSame(2, preg_match_all('/data-agenda-item data-id="\d+"\s*hidden/', $html));
        $this->assertStringContainsString('data-action="agenda-more"', $html);
        $this->assertStringContainsString('Pogledaj još <span class="agenda-load__left" data-agenda-left>(2)</span>', $html);
        $this->assertSame(2, preg_match_all('/data-agenda-day\s*hidden/', $html), 'dani 20. i 21. su skriveni');
    }

    public function test_danasnji_zavrsen_termin_ne_zauzima_mesto_ali_se_broji(): void
    {
        // Sada je 10:00
        $this->makeReservation(['name' => 'Jutros Gotova', 'status' => 'confirmed', 'date' => '2026-10-14', 'start_time' => '08:00']);
        $this->makeReservation(['name' => 'Popodne', 'status' => 'confirmed', 'date' => '2026-10-14', 'start_time' => '15:00']);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Jutros Gotova')
            ->assertSee('Popodne')
            ->assertSee('<span class="dash-stat__value" data-count="today">2</span>', false);
    }

    public function test_brojevi_na_vrhu_i_oznaka_u_meniju(): void
    {
        $this->makeReservation(['name' => 'Zahtev 1']);
        $this->makeReservation(['name' => 'Zahtev 2', 'start_time' => '16:00']);
        $this->makeReservation(['name' => 'Danas', 'status' => 'confirmed', 'date' => '2026-10-14', 'start_time' => '18:00']);
        $this->makeReservation(['name' => 'Sutra 1', 'status' => 'confirmed', 'date' => '2026-10-15', 'start_time' => '10:00']);
        $this->makeReservation(['name' => 'Sutra 2', 'status' => 'confirmed', 'date' => '2026-10-15', 'start_time' => '11:00']);

        $response = $this->get('/admin/dashboard')->assertOk();

        $response->assertSee('<span class="dash-stat__value" data-count="pending">2</span>', false)
            ->assertSee('<span class="dash-stat__value" data-count="today">1</span>', false)
            ->assertSee('<span class="dash-stat__value" data-count="tomorrow">2</span>', false);

        // Oznaka sa brojem zahteva vidi se i na drugim admin stranicama
        $this->get('/admin/categories')
            ->assertOk()
            ->assertSee('aria-label="2 čeka potvrdu"', false);
    }

    public function test_bez_zahteva_prikazuje_poruku_i_krije_oznaku(): void
    {
        $response = $this->get('/admin/dashboard')->assertOk();

        $response->assertSee('Sve je obrađeno');
        $this->assertMatchesRegularExpression('/class="nav-badge" data-pending-badge\s+hidden/', $response->getContent());
        $this->assertMatchesRegularExpression('/class="tabbar__badge" data-pending-badge\s+hidden/', $response->getContent());
    }

    public function test_tekst_klijenta_se_ne_izvrsava_kao_html(): void
    {
        $this->makeReservation([
            'name' => '<script>alert(1)</script>',
            'note' => '<img src=x onerror=alert(2)>',
        ]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_meni_nema_mrtvih_linkova_i_stranica_se_ne_indeksira(): void
    {
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('href="#"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('href="' . route('admin.calendar') . '"', false)
            ->assertSee('href="' . route('admin.services.index') . '"', false)
            ->assertSee('href="' . route('admin.categories.index') . '"', false);
    }

    public function test_link_ka_kalendaru_otvara_tu_rezervaciju(): void
    {
        $reservation = $this->makeReservation();

        $this->get('/admin/dashboard')
            ->assertSee('href="' . route('admin.calendar', ['reservation' => $reservation->id]) . '"', false);
    }
}
