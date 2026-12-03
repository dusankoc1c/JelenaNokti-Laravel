<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

// Pravi admin nalog ili mu menja lozinku. Podaci se citaju iz .env:
//   ADMIN_USERNAME=admin
//   ADMIN_PASSWORD=...        (najmanje 12 karaktera)
// Pokretanje: php artisan db:seed --class=AdminSeeder
// Posle toga obrisati ADMIN_PASSWORD iz .env. Lozinka se NIKAD ne upisuje u kod.
class AdminSeeder extends Seeder
{
    public const MIN_PASSWORD_LENGTH = 12;

    public function run(): void
    {
        // env() se namerno cita ovde, a ne preko config-a, da lozinka ne zavrsi u
        // bootstrap/cache/config.php posle "php artisan config:cache"
        $username = trim((string) env('ADMIN_USERNAME', 'admin'));
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($username === '') {
            throw new RuntimeException('ADMIN_USERNAME ne sme biti prazan.');
        }

        if ($password === '') {
            throw new RuntimeException(
                'ADMIN_PASSWORD nije podesen u .env. Upisi lozinku i pokreni ponovo. '
                . 'Ako je konfiguracija kesirana, prvo pokreni: php artisan config:clear'
            );
        }

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException(
                'ADMIN_PASSWORD mora imati najmanje ' . self::MIN_PASSWORD_LENGTH . ' karaktera.'
            );
        }

        $admin = User::where('username', $username)->first();
        $isNew = ($admin === null);

        if ($isNew) {
            $admin = new User();
            $admin->username = $username;
        }

        $admin->password = Hash::make($password);
        // Nova lozinka ponistava i stare "zapamti me" tokene
        $admin->setRememberToken(Str::random(60));
        $admin->save();

        if (!$isNew) {
            $this->logOutEverywhere($admin);
        }

        if ($this->command !== null) {
            if ($isNew) {
                $this->command->info('Admin "' . $username . '" je napravljen.');
            } else {
                $this->command->info('Lozinka za admina "' . $username . '" je promenjena; sve postojece prijave su odjavljene.');
            }

            $this->command->warn('Obrisi ADMIN_PASSWORD iz .env fajla.');
        }
    }

    // Posle promene lozinke niko ne sme da ostane prijavljen sa starom sesijom
    private function logOutEverywhere(User $admin): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');

        if (!Schema::hasTable($table)) {
            return;
        }

        DB::table($table)->where('user_id', $admin->id)->delete();
    }
}
