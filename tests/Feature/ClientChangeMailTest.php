<?php

namespace Tests\Feature;

use App\Mail\ReservationCancelledMail;
use App\Mail\ReservationRejectedMail;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Mejl klijentu kad admin odbije zahtev ili otkaze termin
class ClientChangeMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon_contact.name' => 'Nails By Jeca',
            'salon_contact.phone' => '+381 64 000 0000',
            'salon_contact.instagram' => '@nailssbyjeca',
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));

        $this->actingAsAdmin();
    }

    private function makeReservation(array $overrides = []): Reservation
    {
        $reservation = Reservation::create(array_merge([
            'name' => 'Marija Jovanovic',
            'phone' => '+381641234567',
            'email' => 'marija@example.com',
            'contact_method' => 'viber',
            'contact_value' => '+381641234567',
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'slot_count' => 2,
            'duration_minutes' => 60,
            'price' => 1500,
            'status' => 'pending',
            'source' => 'client',
        ], $overrides));

        $reservation->items()->create([
            'service_id' => null,
            'service_name' => 'Gel lak',
            'options_text' => 'Duzina: duga',
            'price' => 1500,
            'duration_minutes' => 60,
        ]);

        foreach (['14:00', '14:30'] as $time) {
            ReservationSlot::create(['reservation_id' => $reservation->id, 'date' => $reservation->date, 'start_time' => $time]);
        }

        return $reservation;
    }

    // ----- Odbijanje -----
    public function test_odbijanje_salje_mejl_sa_porukom(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation();

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject', [
            'reason' => '  Taj dan je popunjen, slobodno je u petak.  ',
            'notify' => true,
        ])->assertOk()->assertJson([
            'mail_sent' => true,
            'message' => 'Zahtev je uklonjen. Klijent je dobio mejl.',
        ]);

        $fresh = $reservation->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Taj dan je popunjen, slobodno je u petak.', $fresh->cancel_reason);
        $this->assertDatabaseMissing('reservation_slots', ['reservation_id' => $reservation->id]);

        Mail::assertSent(ReservationRejectedMail::class, 1);
        Mail::assertSent(ReservationRejectedMail::class, fn ($mail) => $mail->hasTo('marija@example.com'));
    }

    public function test_odbijanje_bez_izbora_salje_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation();

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject')->assertOk();

        Mail::assertSent(ReservationRejectedMail::class, 1);
    }

    public function test_odbijanje_kad_admin_iskljuci_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation();

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject', ['reason' => 'Interno', 'notify' => false])
            ->assertOk()
            ->assertJson(['mail_sent' => null, 'message' => 'Zahtev je uklonjen.']);

        $this->assertSame('rejected', $reservation->fresh()->status);
        $this->assertSame('Interno', $reservation->fresh()->cancel_reason);
        Mail::assertNothingSent();
    }

    public function test_uklanjanje_zahteva_ciji_je_termin_prosao_ne_salje_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation(['date' => '2026-10-13']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject', ['notify' => true])->assertOk();

        $this->assertSame('rejected', $reservation->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_vec_obradjen_zahtev_ne_salje_mejl_ponovo(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation();

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject')->assertOk();
        $this->postJson('/admin/reservations/' . $reservation->id . '/reject')->assertStatus(422);

        Mail::assertSent(ReservationRejectedMail::class, 1);
    }

    public function test_predugacka_poruka_se_odbija(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation();

        $this->postJson('/admin/reservations/' . $reservation->id . '/reject', ['reason' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->assertSame('pending', $reservation->fresh()->status);
        Mail::assertNothingSent();
    }

    // ----- Otkazivanje -----
    public function test_otkazivanje_salje_mejl_sa_razlogom(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation(['status' => 'confirmed']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel', ['reason' => 'Razbolela sam se.', 'notify' => true])
            ->assertOk();

        $fresh = $reservation->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertSame('Razbolela sam se.', $fresh->cancel_reason);
        $this->assertDatabaseMissing('reservation_slots', ['reservation_id' => $reservation->id]);

        Mail::assertSent(ReservationCancelledMail::class, fn ($mail) => $mail->hasTo('marija@example.com'));
        Mail::assertNotSent(ReservationRejectedMail::class);
    }

    public function test_otkazivanje_kad_admin_iskljuci_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation(['status' => 'confirmed']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel', ['notify' => false])->assertOk();

        $this->assertSame('cancelled', $reservation->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_otkazivanje_rucnog_termina_bez_mejla(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation(['status' => 'confirmed', 'source' => 'admin', 'email' => null]);

        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel', ['reason' => 'Beleska', 'notify' => true])
            ->assertOk();

        $this->assertSame('cancelled', $reservation->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_dvostruko_otkazivanje_salje_samo_jedan_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation(['status' => 'confirmed']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel')->assertOk();
        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel')->assertStatus(422);

        Mail::assertSent(ReservationCancelledMail::class, 1);
    }

    public function test_greska_pri_slanju_ne_vraca_termin(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp je pao'));
        $reservation = $this->makeReservation(['status' => 'confirmed']);

        $this->postJson('/admin/reservations/' . $reservation->id . '/cancel')
            ->assertOk()
            ->assertJson([
                'mail_sent' => false,
                'message' => 'Termin je otkazan. Mejl klijentu nije poslat, javi se klijentu sama.',
            ]);

        $this->assertSame('cancelled', $reservation->fresh()->status);
        Log::shouldHaveReceived('error')->once();
    }

    // ----- Sadrzaj -----
    public function test_mejl_o_odbijanju_ima_termin_poruku_i_link(): void
    {
        $reservation = $this->makeReservation(['cancel_reason' => "Popunjeno.\n<b>Petak</b> je slobodan."]);
        $mail = new ReservationRejectedMail($reservation);

        $mail->assertHasSubject('Termin nije potvrđen: Utorak, 20. oktobar 2026. u 14:00');
        $mail->assertSeeInHtml('Termin nije potvrđen');
        $mail->assertSeeInHtml('14:00 - 15:00');
        $mail->assertSeeInHtml('Gel lak (Duzina: duga) - 1.500 RSD');
        $mail->assertSeeInHtml('Popunjeno.<br />', false);
        // Tekst koji upise admin se ne izvrsava kao HTML
        $mail->assertSeeInHtml('&lt;b&gt;Petak&lt;/b&gt;', false);
        $mail->assertDontSeeInHtml('<b>Petak</b>', false);
        $mail->assertSeeInHtml(config('app.url') . '/#usluge');
        $mail->assertSeeInText('Popunjeno.');
        $mail->assertSeeInText(config('app.url') . '/#usluge');
    }

    public function test_mejl_o_otkazivanju_bez_razloga(): void
    {
        $reservation = $this->makeReservation(['status' => 'cancelled']);
        $mail = new ReservationCancelledMail($reservation);

        $mail->assertHasSubject('Termin je otkazan: Utorak, 20. oktobar 2026. u 14:00');
        $mail->assertSeeInHtml('Termin je otkazan');
        $mail->assertSeeInHtml('Zakažite novi termin');
        $mail->assertDontSeeInHtml('Poruka salona');
        $mail->assertDontSeeInText('Poruka salona');
    }

    // ----- Admin ekrani -----
    public function test_kontrolna_tabla_nudi_mejl_samo_kad_ima_smisla(): void
    {
        $this->makeReservation(['name' => 'Buduci Zahtev']);
        $this->makeReservation(['name' => 'Stari Zahtev', 'date' => '2026-10-13', 'start_time' => '16:00']);

        $response = $this->get('/admin/dashboard')->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'data-notify checked'));
        $response->assertSee('Termin je već prošao, pa klijent ne dobija mejl.');
    }
}
