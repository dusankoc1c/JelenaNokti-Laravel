<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationSlot;
use Illuminate\Support\Facades\DB;

class ReservationExpiryService
{

    public function releaseExpired(): int
    {
        $overdueIds = Reservation::where('status', Reservation::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('id')
            ->all();

        if (count($overdueIds) == 0) {
            return 0;
        }

        DB::transaction(function () use ($overdueIds) {
            Reservation::whereIn('id', $overdueIds)->update(['status' => Reservation::STATUS_EXPIRED]);
            ReservationSlot::whereIn('reservation_id', $overdueIds)->delete();
        });

        return count($overdueIds);
    }
}
