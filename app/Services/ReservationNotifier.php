<?php

namespace App\Services;

use App\Mail\NewReservationRequestMail;
use App\Mail\ReservationApprovedMail;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Slanje mejlova. Greska pri slanju se samo upisuje u log i nikad ne ponistava rezervaciju.
class ReservationNotifier
{
    // Adminu: stigao je novi zahtev klijenta
    public function notifyAdminAboutNewRequest(Reservation $reservation): void
    {
        $adminEmail = config('salon_contact.admin_email');

        if ($adminEmail === null || $adminEmail === '') {
            Log::warning('Mejl adminu nije poslat: SALON_ADMIN_EMAIL nije podesen (rezervacija ' . $reservation->id . ').');

            return;
        }

        try {
            Mail::to($adminEmail)->send(new NewReservationRequestMail($reservation));
        } catch (\Throwable $exception) {
            Log::error('Mejl adminu nije poslat (rezervacija ' . $reservation->id . '): ' . $exception->getMessage());
        }
    }

    // Klijentu: termin je potvrdjen
    public function notifyClientAboutApproval(Reservation $reservation): void
    {
        if ($reservation->email === null || $reservation->email === '') {
            return;
        }

        try {
            Mail::to($reservation->email)->send(new ReservationApprovedMail($reservation));
        } catch (\Throwable $exception) {
            Log::error('Mejl klijentu nije poslat (rezervacija ' . $reservation->id . '): ' . $exception->getMessage());
        }
    }
}
