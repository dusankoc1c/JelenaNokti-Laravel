<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManualReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationNotifier;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationService $reservationService,
        private ReservationNotifier $reservationNotifier
    ) {}

    // Rucno upisivanje termina (klijent zove telefonom ili dolazi uzivo)
    public function store(ManualReservationRequest $request)
    {
        $this->reservationService->createManual($request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.reservation_created'),
        ]);
    }

    // Odobravanje zahteva na cekanju. Cena je opciona (bez nje "Na upit" ostaje "Na upit").
    public function approve(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ], [
            'price.numeric' => __('messages.reservation_price_invalid'),
            'price.min' => __('messages.reservation_price_invalid'),
            'price.max' => __('messages.reservation_price_invalid'),
        ]);

        $price = null;

        if (isset($data['price'])) {
            $price = $data['price'];
        }

        $approved = $this->reservationService->approve($reservation, $price);

        // Mejl klijentu (ako slanje ne uspe, odobravanje ostaje na snazi, greska ide u log,
        // a admin u poruci vidi da treba sam da se javi klijentu)
        $mailSent = $this->reservationNotifier->notifyClientAboutApproval($approved);

        return response()->json([
            'status' => 'ok',
            'message' => $this->resultMessage('messages.reservation_approved', $mailSent),
            'mail_sent' => $mailSent,
        ]);
    }

    // Odbijanje zahteva na cekanju: termin se oslobadja, a klijent dobija mejl
    // (osim ako admin iskljuci "Posalji klijentu mejl" ili je termin vec prosao)
    public function reject(Request $request, Reservation $reservation)
    {
        $data = $request->validate($this->messageRules());

        $rejected = $this->reservationService->reject($reservation, $this->cleanReason($data));

        $mailSent = null;

        if ($request->boolean('notify', true)) {
            $mailSent = $this->reservationNotifier->notifyClientAboutRejection($rejected);
        }

        return response()->json([
            'status' => 'ok',
            'message' => $this->resultMessage('messages.reservation_rejected', $mailSent),
            'mail_sent' => $mailSent,
        ]);
    }

    // Otkazivanje rezervacije (potvrdjene, a po potrebi i one na cekanju)
    public function cancel(Request $request, Reservation $reservation)
    {
        $data = $request->validate($this->messageRules());

        $cancelled = $this->reservationService->cancel($reservation, 'admin', $this->cleanReason($data));

        $mailSent = null;

        if ($request->boolean('notify', true)) {
            $mailSent = $this->reservationNotifier->notifyClientAboutCancellation($cancelled);
        }

        return response()->json([
            'status' => 'ok',
            'message' => $this->resultMessage('messages.reservation_cancelled', $mailSent),
            'mail_sent' => $mailSent,
        ]);
    }

    // Poruka adminu posle akcije: da li je klijent dobio mejl
    private function resultMessage(string $key, ?bool $mailSent): string
    {
        $message = __($key);

        if ($mailSent === true) {
            return $message . ' ' . __('messages.client_mail_sent');
        }

        if ($mailSent === false) {
            return $message . ' ' . __('messages.client_mail_failed');
        }

        return $message;
    }

    // Poruka klijentu (razlog) i izbor da li se salje mejl
    private function messageRules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'notify' => ['sometimes', 'boolean'],
        ];
    }

    private function cleanReason(array $data): ?string
    {
        if (!isset($data['reason'])) {
            return null;
        }

        $reason = trim($data['reason']);

        if ($reason === '') {
            return null;
        }

        return $reason;
    }
}
