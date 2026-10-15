<?php

namespace App\Http\Controllers;

use App\Services\AvailabilityService;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(
        private AvailabilityService $availabilityService,
        private CartService $cartService
    ){}

    public function month(Request $request){
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $lines = $this->cartService->getLines();

        if (count($lines) == 0) {
            return response()->json([
                'message' => __('messages.booking_cart_empty'),
            ], 422);
        }

        $summary = $this->cartService->getSummary($lines);
        $slotCount = $this->availabilityService->getSlotCountForMinutes($summary['minutes']);

        $firstDay = Carbon::createFromFormat('Y-m-d', $data['month'] . '-01')->startOfDay();
        $lastDay = $firstDay->copy()->endOfMonth();

        $days = $this->availabilityService->getFreeStartTimesForRange(
            $firstDay->toDateString(),
            $lastDay->toDateString(),
            $slotCount
        );

        return response()->json([
            'month' => $data['month'],
            'slot_count' => $slotCount,
            'block_minutes' => $slotCount * (int) config('salon.slot_minutes'),
            'days' => $days,
        ]);
    }
}
