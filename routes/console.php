<?php

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationSlot;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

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
