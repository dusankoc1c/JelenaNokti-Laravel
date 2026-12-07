<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Zastita admin prijave od pogadjanja lozinke
class AdminLoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'tajna-lozinka-123';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['username' => 'admin', 'password' => self::PASSWORD]);
    }

    private function attempt(string $password, string $username = 'admin')
    {
        return $this->from('/admin/login')->post('/admin/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    private function failTimes(int $count, string $username = 'admin'): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->attempt('pogresna-' . $i, $username)->assertSessionHasErrors('username');
        }
    }

    private function assertLockedOut(int $minutes): void
    {
        $messages = require lang_path('sr/messages.php');
        $expected = str_replace(':minutes', (string) $minutes, $messages['auth_throttled']);

        $this->attempt(self::PASSWORD)
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['username' => $expected]);

        $this->assertGuest();
    }

    public function test_posle_pet_gresaka_ni_ispravna_lozinka_ne_prolazi(): void
    {
        $this->failTimes(5);

        $this->assertLockedOut(1);
    }

    public function test_cetiri_greske_ne_blokiraju(): void
    {
        $this->failTimes(4);

        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_blokada_prolazi_posle_minuta(): void
    {
        $this->failTimes(5);
        $this->assertLockedOut(1);

        $this->travel(61)->seconds();

        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_uspesna_prijava_brise_brojac(): void
    {
        $this->failTimes(4);
        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/logout');

        // Brojac je ponisten: opet su dozvoljene 4 greske bez blokade
        $this->failTimes(4);
        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_menjanje_korisnickog_imena_ne_zaobilazi_blokadu_ip_adrese(): void
    {
        // 30 pogresnih pokusaja sa iste IP adrese, svaki put drugo korisnicko ime
        for ($i = 0; $i < 30; $i++) {
            $this->attempt('pogresna', 'korisnik' . $i)->assertSessionHasErrors('username');
        }

        $this->assertLockedOut(60);

        $this->travel(61)->minutes();

        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
    }

    // Ista poruka u oba slucaja, da se ne bi moglo saznati koje korisnicko ime postoji
    public function test_poruka_o_gresci_je_ista_za_nepostojece_ime_i_pogresnu_lozinku(): void
    {
        $messages = require lang_path('sr/messages.php');

        $this->attempt('pogresna')->assertSessionHasErrors(['username' => $messages['auth_failed']]);
        $this->attempt('pogresna', 'nepostojeci')->assertSessionHasErrors(['username' => $messages['auth_failed']]);
    }

    public function test_lozinka_se_ne_vraca_u_formu(): void
    {
        $this->attempt('pogresna')->assertSessionHasInput('username', 'admin');

        $this->assertNull(session()->getOldInput('password'));
    }
}
