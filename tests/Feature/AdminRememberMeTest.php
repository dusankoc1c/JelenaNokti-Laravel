<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

// "Zapamti me na ovom uredjaju" na admin prijavi
class AdminRememberMeTest extends TestCase
{
    use RefreshDatabase;

    private function recallerName(): string
    {
        return Auth::guard()->getRecallerName();
    }

    public function test_bez_oznake_nema_trajnog_kolacica(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'tajna-lozinka-123'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertCookieMissing($this->recallerName());
    }

    public function test_sa_oznakom_admin_ostaje_prijavljen(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'tajna-lozinka-123', 'remember' => '1'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertCookie($this->recallerName());

        $this->assertNotNull($admin->fresh()->remember_token);
    }

    public function test_odjava_ponistava_zapamcenu_prijavu(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'tajna-lozinka-123', 'remember' => '1']);
        $tokenAfterLogin = $admin->fresh()->remember_token;

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        // Novi token: ukradeni ili stari kolacic vise ne vazi
        $this->assertNotSame($tokenAfterLogin, $admin->fresh()->remember_token);
    }

    public function test_forma_ima_oznaku(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('name="remember"', false)
            ->assertSee('Zapamti me na ovom uređaju');
    }
}
