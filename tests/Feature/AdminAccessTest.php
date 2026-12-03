<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Admin panel sme da koristi samo prijavljen admin
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    // Jedine admin rute koje su dostupne bez prijave
    private const PUBLIC_ADMIN_ROUTES = ['admin.login', 'admin.login.submit'];

    private Category $category;
    private Service $service;
    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Nokti', 'sort_order' => 0, 'is_active' => true]);

        $this->service = Service::create([
            'category_id' => $this->category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => 60,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->reservation = Reservation::create([
            'name' => 'Marija Jovanovic',
            'email' => 'marija@example.com',
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '14:00',
            'slot_count' => 2,
            'duration_minutes' => 60,
            'price' => 1500,
            'status' => Reservation::STATUS_PENDING,
            'source' => 'client',
        ]);
    }

    // Sve admin rute osim prijave, sa popunjenim parametrima
    private function protectedAdminRoutes(): array
    {
        $result = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var RoutingRoute $route */
            if (!str_starts_with($route->uri(), 'admin')) {
                continue;
            }

            if (in_array($route->getName(), self::PUBLIC_ADMIN_ROUTES, true)) {
                continue;
            }

            $uri = str_replace(
                ['{category}', '{service}', '{reservation}'],
                [$this->category->id, $this->service->id, $this->reservation->id],
                $route->uri()
            );

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $result[] = [$method, '/' . $uri, $route->getName()];
            }
        }

        return $result;
    }

    public function test_svaka_admin_ruta_osim_prijave_ima_auth_middleware(): void
    {
        $checked = 0;

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'admin')) {
                continue;
            }

            if (in_array($route->getName(), self::PUBLIC_ADMIN_ROUTES, true)) {
                $this->assertContains('guest', $route->gatherMiddleware(), $route->getName() . ' treba guest middleware');
                continue;
            }

            $this->assertContains('auth', $route->gatherMiddleware(), $route->getName() . ' nije zasticena prijavom');
            $checked++;
        }

        // Ako neko greskom promeni prefiks, test ne sme tiho da prodje bez provere
        $this->assertGreaterThanOrEqual(23, $checked);
    }

    public function test_gost_se_sa_svake_admin_stranice_salje_na_prijavu(): void
    {
        foreach ($this->protectedAdminRoutes() as [$method, $uri, $name]) {
            $response = $this->call($method, $uri);

            $this->assertSame(302, $response->getStatusCode(), $method . ' ' . $uri . ' (' . $name . ')');
            $this->assertSame(route('admin.login'), $response->headers->get('Location'), $method . ' ' . $uri);
        }
    }

    public function test_gost_dobija_401_na_json_zahteve(): void
    {
        foreach ($this->protectedAdminRoutes() as [$method, $uri, $name]) {
            $this->json($method, $uri)->assertStatus(401);
        }
    }

    public function test_gost_ne_moze_nista_da_promeni(): void
    {
        $this->post('/admin/categories', ['name' => 'Upad', 'is_active' => 1]);
        $this->postJson('/admin/reservations/' . $this->reservation->id . '/approve', ['price' => 1]);
        $this->postJson('/admin/reservations/' . $this->reservation->id . '/cancel');
        $this->postJson('/admin/calendar/day', ['date' => now()->addDay()->toDateString(), 'closed' => true]);
        $this->delete('/admin/services/' . $this->service->id);
        $this->delete('/admin/categories/' . $this->category->id);

        $this->assertSame(1, Category::count());
        $this->assertDatabaseHas('services', ['id' => $this->service->id]);
        $this->assertSame(Reservation::STATUS_PENDING, $this->reservation->fresh()->status);
        $this->assertSame(1500.0, (float) $this->reservation->fresh()->price);
        $this->assertDatabaseCount('closed_days', 0);
    }

    public function test_prijavljen_admin_vidi_admin_stranice(): void
    {
        $this->actingAsAdmin();

        $pages = [
            '/admin/dashboard',
            '/admin/categories',
            '/admin/categories/create',
            '/admin/categories/' . $this->category->id . '/edit',
            '/admin/services',
            '/admin/services/create',
            '/admin/services/' . $this->service->id . '/edit',
            '/admin/calendar',
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_prijava_sa_ispravnim_podacima_vodi_na_kontrolnu_tablu(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'tajna-lozinka-123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_pogresna_lozinka_ne_prijavljuje(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        $this->from('/admin/login')
            ->post('/admin/login', ['username' => 'admin', 'password' => 'pogresna'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_posle_prijave_otvara_stranicu_koju_je_admin_trazio(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => 'tajna-lozinka-123']);

        // Link iz mejla ka rezervaciji, otvoren bez prijave
        $calendarUrl = route('admin.calendar', ['reservation' => $this->reservation->id]);
        $this->get($calendarUrl)->assertRedirect(route('admin.login'));

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'tajna-lozinka-123'])
            ->assertRedirect($calendarUrl);
    }

    public function test_prijavljen_admin_se_sa_prijave_vraca_na_kontrolnu_tablu(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_odjava_zatvara_admin_panel(): void
    {
        $this->actingAsAdmin();

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_klijentske_stranice_ostaju_javne(): void
    {
        $this->get('/')->assertOk();
        $this->get('/korpa')->assertOk();
        $this->getJson('/korpa/stanje')->assertOk();
    }
}
