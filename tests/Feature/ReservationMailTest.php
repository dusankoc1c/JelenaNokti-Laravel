<?php

namespace Tests\Feature;

use App\Mail\NewReservationRequestMail;
use App\Mail\ReservationApprovedMail;
use App\Models\Category;
use App\Models\Reservation;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationMailTest extends TestCase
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
            'salon_contact.name' => 'Nails By Jeca',
            'salon_contact.address' => 'Bulevar Nemanjića 12, 18000 Niš',
            'salon_contact.phone' => '+381 64 000 0000',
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

    private function validPayload(): array
    {
        return [
            'date' => '2026-10-20',
            'start_time' => '14:00',
            'name' => 'Marija Jovanovic',
            'contact_method' => 'whatsapp',
            'contact_value' => '064 123 4567',
            'email' => 'marija@example.com',
            'note' => 'Dolazim sa drugaricom',
            'consent' => true,
            'website' => '',
        ];
    }

    // Zahtev na cekanju: utorak 20. oktobar, 14:00 - 15:00
    private function makePendingReservation($price = 1500, $email = 'marija@example.com', string $status = 'pending'): Reservation
    {
        $reservation = Reservation::create([
            'name' => 'Marija Jovanovic',
            'phone' => '+381641234567',
            'email' => $email,
            'contact_method' => 'whatsapp',
            'contact_value' => '+381641234567',
            'note' => 'Dolazim sa drugaricom',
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

        return $reservation;
    }

    // ----- Slanje -----
    public function test_novi_zahtev_salje_mejl_adminu(): void
    {
        Mail::fake();
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        Mail::assertSent(NewReservationRequestMail::class, 1);
        Mail::assertSent(NewReservationRequestMail::class, function ($mail) {
            return $mail->hasTo('admin@example.com');
        });
        Mail::assertNotSent(ReservationApprovedMail::class);
    }

    public function test_greska_pri_slanju_ne_kvari_zahtev(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp je pao'));
        $service = $this->makeService(60);

        $response = $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload());

        // Klijent vidi uspeh, zahtev je u bazi, a greska je u logu
        $response->assertOk();
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseHas('reservations', ['status' => 'pending']);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_bez_adrese_admina_zahtev_prolazi_a_mejl_se_preskace(): void
    {
        Mail::fake();
        config(['salon_contact.admin_email' => null]);
        $service = $this->makeService(60);

        $this->withSession(['cart' => [$service->id => []]])
            ->postJson('/zakazivanje', $this->validPayload())
            ->assertOk();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_odobravanje_salje_mejl_klijentu(): void
    {
        Mail::fake();
        $reservation = $this->makePendingReservation();

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/approve')->assertOk();

        Mail::assertSent(ReservationApprovedMail::class, 1);
        Mail::assertSent(ReservationApprovedMail::class, function ($mail) {
            return $mail->hasTo('marija@example.com');
        });
    }

    public function test_admin_vidi_da_je_klijent_dobio_mejl_o_potvrdi(): void
    {
        Mail::fake();
        $reservation = $this->makePendingReservation();

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/approve')
            ->assertOk()
            ->assertJson([
                'mail_sent' => true,
                'message' => __('messages.reservation_approved') . ' ' . __('messages.client_mail_sent'),
            ]);
    }

    public function test_admin_vidi_kad_mejl_o_potvrdi_nije_poslat(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp je pao'));
        $reservation = $this->makePendingReservation();

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/approve')
            ->assertOk()
            ->assertJson([
                'mail_sent' => false,
                'message' => __('messages.reservation_approved') . ' ' . __('messages.client_mail_failed'),
            ]);

        $this->assertSame('confirmed', $reservation->fresh()->status);
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->once();
    }

    public function test_odbijanje_bez_obavestenja_ne_salje_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makePendingReservation();

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/reject', ['notify' => false])->assertOk();

        Mail::assertNothingSent();
    }

    public function test_neuspelo_odobravanje_ne_salje_mejl(): void
    {
        Mail::fake();
        $reservation = $this->makePendingReservation(1500, 'marija@example.com', 'confirmed');

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/approve')->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_zahtev_bez_mejla_se_odobrava_bez_slanja(): void
    {
        Mail::fake();
        $reservation = $this->makePendingReservation(1500, null);

        $this->actingAsAdmin()->postJson('/admin/reservations/' . $reservation->id . '/approve')
            ->assertOk()
            ->assertJson(['mail_sent' => null, 'message' => __('messages.reservation_approved')]);

        $this->assertSame('confirmed', $reservation->fresh()->status);
        Mail::assertNothingSent();
    }

    // ----- Sadrzaj -----
    public function test_mejl_adminu_ima_podatke_i_link_ka_rezervaciji(): void
    {
        $reservation = $this->makePendingReservation();
        $mail = new NewReservationRequestMail($reservation);

        $mail->assertSeeInHtml('Marija Jovanovic');
        $mail->assertSeeInHtml('Utorak, 20. oktobar 2026.');
        $mail->assertSeeInHtml('14:00 - 15:00');
        $mail->assertSeeInHtml('Gel lak (Duzina: duga) - 1.500 RSD');
        $mail->assertSeeInHtml('WhatsApp: +381641234567');
        $mail->assertSeeInHtml('marija@example.com');
        $mail->assertSeeInHtml('Dolazim sa drugaricom');
        $mail->assertSeeInHtml('reservation=' . $reservation->id);
        $mail->assertSeeInText('Marija Jovanovic');
        $mail->assertSeeInText('reservation=' . $reservation->id);
    }

    public function test_mejl_klijentu_ima_termin_i_podatke_salona(): void
    {
        $reservation = $this->makePendingReservation();
        $mail = new ReservationApprovedMail($reservation);

        $mail->assertSeeInHtml('Vaš termin je potvrđen');
        $mail->assertSeeInHtml('Utorak, 20. oktobar 2026.');
        $mail->assertSeeInHtml('14:00 - 15:00');
        $mail->assertSeeInHtml('Gel lak (Duzina: duga) - 1.500 RSD');
        $mail->assertSeeInHtml('Bulevar Nemanjića 12');
        $mail->assertSeeInHtml('+381 64 000 0000');
        $mail->assertSeeInText('Bulevar Nemanjića 12');
        $mail->assertDontSeeInHtml('dogovara se u salonu');
    }

    public function test_mejl_klijentu_za_cenu_na_upit(): void
    {
        $reservation = $this->makePendingReservation(null);
        $mail = new ReservationApprovedMail($reservation);

        $mail->assertSeeInHtml('Na upit');
        $mail->assertSeeInHtml('dogovara se u salonu');
    }
}
