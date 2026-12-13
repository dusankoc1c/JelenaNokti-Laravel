<?php

namespace App\Services;

use App\Mail\NewReservationRequestMail;
use App\Mail\ReservationApprovedMail;
use App\Mail\ReservationCancelledMail;
use App\Mail\ReservationRejectedMail;
use App\Models\Reservation;
use Carbon\Carbon;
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

    // Klijentu: termin je potvrdjen. Vraca null ako klijent nema email,
    // inace da li je mejl poslat (da admin zna da li treba sam da se javi klijentu).
    public function notifyClientAboutApproval(Reservation $reservation): ?bool
    {
        if (!$this->hasEmail($reservation)) {
            return null;
        }

        return $this->sendToClient($reservation, fn () => new ReservationApprovedMail($reservation));
    }

    // Klijentu: zahtev nije prihvacen. Vraca null ako mejl nije ni trebalo slati,
    // inace da li je poslat (da admin zna da li treba sam da se javi klijentu).
    public function notifyClientAboutRejection(Reservation $reservation): ?bool
    {
        if (!$this->canNotifyAboutChange($reservation)) {
            return null;
        }

        return $this->sendToClient($reservation, fn () => new ReservationRejectedMail($reservation));
    }

    // Klijentu: salon je otkazao termin (povratna vrednost kao iznad)
    public function notifyClientAboutCancellation(Reservation $reservation): ?bool
    {
        if (!$this->canNotifyAboutChange($reservation)) {
            return null;
        }

        return $this->sendToClient($reservation, fn () => new ReservationCancelledMail($reservation));
    }

    // Mejl o odbijanju ili otkazivanju ima smisla samo ako klijent ima email
    // i termin jos nije prosao (za stare zahteve koje admin samo cisti ne saljemo nista)
    public function canNotifyAboutChange(Reservation $reservation): bool
    {
        if (!$this->hasEmail($reservation)) {
            return false;
        }

        return Carbon::parse($reservation->date . ' ' . $reservation->start_time)->isFuture();
    }

    private function hasEmail(Reservation $reservation): bool
    {
        return $reservation->email !== null && $reservation->email !== '';
    }

    private function sendToClient(Reservation $reservation, callable $makeMail): bool
    {
        try {
            Mail::to($reservation->email)->send($makeMail());

            return true;
        } catch (\Throwable $exception) {
            Log::error('Mejl klijentu nije poslat (rezervacija ' . $reservation->id . '): ' . $exception->getMessage());

            return false;
        }
    }
}
