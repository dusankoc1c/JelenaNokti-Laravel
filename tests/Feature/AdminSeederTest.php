<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

// Admin nalog se pravi iskljucivo sa lozinkom iz .env (nikad iz koda)
class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private const VARIABLES = ['ADMIN_USERNAME', 'ADMIN_PASSWORD'];

    protected function tearDown(): void
    {
        foreach (self::VARIABLES as $name) {
            unset($_ENV[$name], $_SERVER[$name]);
        }

        parent::tearDown();
    }

    private function setEnv(string $name, string $value): void
    {
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }

    private function runSeeder(): void
    {
        (new AdminSeeder())->run();
    }

    public function test_pravi_admina_sa_lozinkom_iz_env(): void
    {
        $this->setEnv('ADMIN_USERNAME', 'jelena');
        $this->setEnv('ADMIN_PASSWORD', 'dugacka-lozinka-2026');

        $this->runSeeder();

        $admin = User::where('username', 'jelena')->firstOrFail();
        $this->assertNotSame('dugacka-lozinka-2026', $admin->password);
        $this->assertTrue(Hash::check('dugacka-lozinka-2026', $admin->password));

        $this->post('/admin/login', ['username' => 'jelena', 'password' => 'dugacka-lozinka-2026'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_bez_korisnickog_imena_koristi_admin(): void
    {
        $this->setEnv('ADMIN_PASSWORD', 'dugacka-lozinka-2026');

        $this->runSeeder();

        $this->assertDatabaseHas('users', ['username' => 'admin']);
    }

    public function test_bez_lozinke_ne_pravi_nalog(): void
    {
        try {
            $this->runSeeder();
            $this->fail('Seeder je morao da prijavi gresku.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('ADMIN_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_kratka_lozinka_se_odbija(): void
    {
        $this->setEnv('ADMIN_PASSWORD', 'kratka');

        $this->expectException(RuntimeException::class);

        try {
            $this->runSeeder();
        } finally {
            $this->assertDatabaseCount('users', 0);
        }
    }

    public function test_ponovno_pokretanje_menja_lozinku_i_odjavljuje_stare_sesije(): void
    {
        config(['session.driver' => 'database']);

        $this->setEnv('ADMIN_PASSWORD', 'prva-lozinka-12345');
        $this->runSeeder();
        $admin = User::where('username', 'admin')->firstOrFail();

        DB::table('sessions')->insert([
            'id' => 'stara-sesija',
            'user_id' => $admin->id,
            'payload' => '',
            'last_activity' => time(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'gost-sesija',
            'user_id' => null,
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->setEnv('ADMIN_PASSWORD', 'druga-lozinka-67890');
        $this->runSeeder();

        // Isti nalog, nova lozinka
        $this->assertDatabaseCount('users', 1);
        $admin->refresh();
        $this->assertTrue(Hash::check('druga-lozinka-67890', $admin->password));
        $this->assertFalse(Hash::check('prva-lozinka-12345', $admin->password));

        // Admin je odjavljen svuda, tudje (gost) sesije su netaknute
        $this->assertDatabaseMissing('sessions', ['id' => 'stara-sesija']);
        $this->assertDatabaseHas('sessions', ['id' => 'gost-sesija']);
    }

    public function test_database_seeder_poziva_admin_seeder(): void
    {
        $this->setEnv('ADMIN_PASSWORD', 'dugacka-lozinka-2026');

        $this->seed();

        $this->assertDatabaseHas('users', ['username' => 'admin']);
    }
}
