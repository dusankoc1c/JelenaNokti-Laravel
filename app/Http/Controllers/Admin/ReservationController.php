<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManualReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $reservationService) {}

    public function store(ManualReservationRequest $request)
    {
        $this->reservationService->createManual($request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.reservation_created'),
        ]);
    }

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

        $this->reservationService->approve($reservation, $price);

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
