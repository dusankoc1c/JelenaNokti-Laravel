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

        // Mejl klijentu (ako slanje ne uspe, odobravanje ostaje na snazi, a greska ide u log)
        $this->reservationNotifier->notifyClientAboutApproval($approved);

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.reservation_approved'),
        ]);
    }

    // Uklanjanje zahteva na cekanju (termin se oslobadja, klijentu se nista ne salje)
    public function reject(Reservation $reservation)
    {
        $this->reservationService->reject($reservation);

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.reservation_rejected'),
        ]);
    }

    // Otkazivanje rezervacije (potvrdjene, a po potrebi i one na cekanju)
    public function cancel(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = null;

        if (isset($data['reason'])) {
            $reason = $data['reason'];
        }

        $this->reservationService->cancel($reservation, 'admin', $reason);

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.reservation_cancelled'),
        ]);
    }
}
