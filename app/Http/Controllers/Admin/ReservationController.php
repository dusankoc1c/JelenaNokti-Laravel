<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManualReservationRequest;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{

    public function __construct(private ReservationService $reservationService){}

    public function store(ManualReservationRequest $request){
        $this->reservationService->createManual($request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => 'Reservation created successfully!'
        ]);
    }

    public function cancel(Request $request, Reservation $reservation){
        $data = request()->validate([
            'reason' => ['nullable', 'string', 'max:500']
        ]);

        $reason = null;

        if(isset($data['reason'])){
            $reason = $data['reason'];
        }

        $this->reservationService->cancel($reservation, 'admin',$reason);

        return response()->json([
            'status' => 'ok',
            'message' => 'Reservation cancelled successfully!'
        ]);
    }
}
