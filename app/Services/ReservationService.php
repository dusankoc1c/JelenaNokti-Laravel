<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(private CalendarService $calendarService)
    {
    }

    public function createManual(array $data)
    {
        $date = $data['date'];
        $startTime = $data['start_time'];
        $slotCount = (int)$data['slot_count'];
        $slotMinutes = (int)config('salon.slot_minutes');

        $slotTimes = $this->calendarService->getSlotTimes();
        $startIndex = array_search($startTime, $slotTimes, true);

        if($startIndex === false){
            throw ValidationException::withMessages([
                'start_time' => __('messages.calendar_invalid_time')
            ]);
        }

        if($startIndex + $slotCount > count($slotTimes)){
            throw ValidationException::withMessages([
                'slot_count' => __('messages.reservation_out_of_hours')
            ]);
        }

        if($this->calendarService->isDayClosed($date)){
            throw ValidationException::withMessages([
                'date' => __('messages.reservation_day_closed')
            ]);
        }

        $neededTimes = array_slice($slotTimes, $startIndex, $slotCount );

        $this->assertSlotsFree($date, $neededTimes);

        $title = $this->getOptional($data, 'title');
        if ($title === null) {
            $title = 'Rezervacija';
        }

        $price = $this->getOptional($data, 'price');
        $durationMinutes = $slotCount * $slotMinutes;

        try{
            return DB::transaction(function () use ($data, $date, $startTime, $slotCount, $durationMinutes, $price, $title, $neededTimes) {
                $reservation = Reservation::create([
                    'name' => trim($data['name']),
                    'phone' => $this->getOptional($data, 'phone'),
                    'email' => $this->getOptional($data, 'email'),
                    'note' => $this->getOptional($data, 'note'),
                    'date' => $date,
                    'start_time' => $startTime,
                    'slot_count' => $slotCount,
                    'duration_minutes' => $durationMinutes,
                    'price' => $price,
                    'status' => Reservation::STATUS_CONFIRMED,
                    'source' => 'admin',
                ]);

                $reservation->items()->create([
                   'service_id' => null,
                   'service_name' => $title,
                   'price' => $price,
                    'duration_minutes' => $durationMinutes
                ]);

                foreach ($neededTimes as $time) {
                    ReservationSlot::create([
                        'reservation_id' => $reservation->id,
                        'date' => $date,
                        'start_time' => $time,
                    ]);
                }

                return $reservation;
            });
        }  catch (UniqueConstraintViolationException $exception) {
                // Duplirani termin u reservation_slots: neko je u medjuvremenu zauzeo termin
            throw ValidationException::withMessages([
            'start_time' => __('messages.reservation_slot_taken', ['time' => $startTime]),
            ]);
            }
    }


    public function assertSlotsFree(string $date, array $times){
        $blockedSlot = BlockedSlot::where('date', $date)
            ->whereIn('start_time', $times)
            ->orderby('start_time')
            ->first();

        if($blockedSlot !== null){
            throw ValidationException::withMessages([
                'start_time' => __('messages.reservation_slot_blocked', ['time' => $blockedSlot->start_time]),
            ]);
        }

        $takenSlot = ReservationSlot::where('date', $date)
            ->whereIn('start_time', $times)
            ->orderby('start_time')
            ->first();

        if($takenSlot !== null){
            throw ValidationException::withMessages([
                'start_time' => __('messages.reservation_slot_taken', ['time' => $takenSlot->start_time])
            ]);
        }
    }

    private function getOptional(array $data, string $key)
    {
        if (!isset($data[$key])) {
            return null;
        }

        $value = $data[$key];

        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === '') {
            return null;
        }

        return $value;
    }

    public function cancel(Reservation $reservation, string $cancelledBy, ?string $reason): void
    {
        if (!in_array($reservation->status, Reservation::ACTIVE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'reservation' => __('messages.reservation_not_active'),
            ]);
        }

        DB::transaction(function () use ($reservation, $cancelledBy, $reason) {
            $reservation->update([
                'status' => Reservation::STATUS_CANCELLED,
                'cancelled_by' => $cancelledBy,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            // Brisanje redova oslobadja termine
            ReservationSlot::where('reservation_id', $reservation->id)->delete();
        });

        // Korak sa mejlovima: ovde ide mejl klijentu "Termin je otkazan" (ako ima email)
    }
}
