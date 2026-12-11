<?php

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationSlot;
use App\Models\Service;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Politika privatnosti: podatke o terminu cuvamo najduze 12 meseci od termina.
// Pokrece se samo svake noci (na serveru treba cron za "php artisan schedule:run").
Artisan::command('reservations:prune', function () {
    $cutoff = now()->subMonths(12)->toDateString();
    $deleted = 0;

    Reservation::where('date', '<', $cutoff)->select('id')->chunkById(200, function ($reservations) use (&$deleted) {
        $ids = $reservations->pluck('id')->all();

        DB::transaction(function () use ($ids) {
            ReservationSlot::whereIn('reservation_id', $ids)->delete();
            ReservationItem::whereIn('reservation_id', $ids)->delete();
            Reservation::whereIn('id', $ids)->delete();
        });

        $deleted += count($ids);
    });

    $this->info('Obrisano starih rezervacija: ' . $deleted);
})->purpose('Brise rezervacije ciji je termin bio pre vise od 12 meseci');

Schedule::command('reservations:prune')->dailyAt('03:15');

// Slike usluga dodate pre automatskog smanjivanja: smanjuje ih i cuva kao WebP.
// Bezbedno je pokrenuti vise puta (vec sredjene slike se preskacu).
Artisan::command('slike:smanji', function (ImageOptimizer $optimizer) {
    $disk = Storage::disk('public');
    $done = 0;
    $skipped = 0;
    $failed = 0;

    Service::whereNotNull('image_path')->orderBy('id')->each(function (Service $service) use ($optimizer, $disk, &$done, &$skipped, &$failed) {
        $oldPath = $service->image_path;

        if (!$disk->exists($oldPath)) {
            $this->warn('Nema fajla za uslugu "' . $service->name . '": ' . $oldPath);
            $failed++;

            return;
        }

        $absolutePath = $disk->path($oldPath);

        if ($optimizer->isOptimized($absolutePath)) {
            $skipped++;

            return;
        }

        $sizeBefore = $disk->size($oldPath);

        try {
            $newPath = $optimizer->storeFromPath($absolutePath, 'services');
        } catch (\Throwable $exception) {
            $message = $exception instanceof ValidationException
                ? collect($exception->errors())->flatten()->first()
                : $exception->getMessage();
            $this->warn('Slika usluge "' . $service->name . '" nije smanjena: ' . $message);
            $failed++;

            return;
        }

        $service->update(['image_path' => $newPath]);
        $disk->delete($oldPath);

        $this->line(sprintf('%s: %d KB -> %d KB', $service->name, round($sizeBefore / 1024), round($disk->size($newPath) / 1024)));
        $done++;
    });

    $this->info("Smanjeno: {$done}, vec sredjeno: {$skipped}, problem: {$failed}");

    return $failed > 0 ? 1 : 0;
})->purpose('Smanjuje slike usluga koje su dodate pre automatskog smanjivanja');

// Provera podesavanja mejla: "php artisan mejl:proba" ili "php artisan mejl:proba neko@primer.rs".
// Lozinka se nikad ne ispisuje.
Artisan::command('mejl:proba {adresa? : Kome se salje probni mejl (podrazumevano SALON_ADMIN_EMAIL)}', function () {
    $mailer = (string) config('mail.default');
    $to = trim((string) ($this->argument('adresa') ?: config('salon_contact.admin_email')));
    $from = (string) config('mail.from.address');

    if (in_array($mailer, ['log', 'array'], true)) {
        $this->error('MAIL_MAILER je "' . $mailer . '", pa se mejlovi ne salju nego samo upisuju u log.');
        $this->line('U .env postavi MAIL_MAILER=smtp, pa pokreni "php artisan config:clear".');

        return 1;
    }

    if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        $this->error('Nema ispravne adrese za probu. Upisi je u komandu (php artisan mejl:proba neko@primer.rs) ili postavi SALON_ADMIN_EMAIL u .env.');

        return 1;
    }

    if ($from === '' || $from === 'hello@example.com') {
        $this->error('MAIL_FROM_ADDRESS nije podesen. Upisi adresu salona sa koje se salje.');

        return 1;
    }

    if ($mailer === 'smtp') {
        $smtp = config('mail.mailers.smtp');
        $username = (string) ($smtp['username'] ?? '');

        $this->line('Server:      ' . ($smtp['host'] ?? '') . ':' . ($smtp['port'] ?? ''));
        $this->line('Nalog:       ' . ($username === '' ? '(nije upisan)' : $username));
        $this->line('Salje se sa: ' . $from);
        $this->line('Salje se na: ' . $to);
        $this->newLine();

        if ((string) ($smtp['password'] ?? '') === '') {
            $this->error('MAIL_PASSWORD nije upisan.');

            return 1;
        }

        if (($smtp['host'] ?? '') === 'smtp.gmail.com' && $username !== '' && strcasecmp($username, $from) !== 0) {
            $this->warn('Gmail salje samo sa adrese naloga: MAIL_FROM_ADDRESS treba da bude ista kao MAIL_USERNAME.');
        }
    }

    try {
        Mail::raw(
            "Ovo je probni mejl sa sajta " . config('salon_contact.name') . ".\n\n"
            . "Ako ga vidis, mejlovi o rezervacijama ce stizati klijentima i salonu.",
            function ($message) use ($to) {
                $message->to($to)->subject('Proba: mejlovi sa sajta rade');
            }
        );
    } catch (\Throwable $exception) {
        $error = $exception->getMessage();

        $this->error('Mejl NIJE poslat.');

        if (str_contains($error, '535') || stripos($error, 'Username and Password not accepted') !== false) {
            $this->line('Server nije prihvatio nalog ili lozinku. Proveri MAIL_USERNAME, a za MAIL_PASSWORD upisi');
            $this->line('lozinku za aplikaciju (16 slova, bez razmaka), ne obicnu lozinku od mejla.');
        } elseif (stripos($error, 'Connection could not be established') !== false || stripos($error, 'timed out') !== false) {
            $this->line('Sajt ne moze da se poveze na mejl server. Proveri MAIL_HOST i MAIL_PORT.');
            $this->line('Ako je ovo na hostingu, mozda je port zatvoren: probaj MAIL_PORT=465 ili pitaj podrsku hostinga.');
        }

        $this->line('Tacna greska: ' . $error);

        return 1;
    }

    $this->info('Mejl je poslat na ' . $to . '. Proveri prijemno sanduce, a ako ga nema, i folder Spam.');

    return 0;
})->purpose('Salje probni mejl da se proveri podesavanje mejla');
