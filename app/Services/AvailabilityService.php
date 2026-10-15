<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\ClosedDay;
use App\Models\ReservationSlot;
use Carbon\Carbon;

class AvailabilityService
{
    public function __construct(
        private CalendarService $calendarService,
        private ReservationExpiryService $expiryService
    ) {}

    public function getSlotCountForMinutes(int $durationMinutes): int
    {
        $slotMinutes = (int) config('salon.slot_minutes');
        $slotCount = (int) ceil($durationMinutes / $slotMinutes);

        if ($slotCount < 1) {
            $slotCount = 1;
        }

        return $slotCount;
    }

    public function getBookableDateRange(): array
    {
        $today = Carbon::today();
        $lastDay = $today->copy()->addDays((int) config('salon.max_days_ahead'));

        return [
            'from' => $today->toDateString(),
            'to' => $lastDay->toDateString(),
        ];
    }

    public function getFreeStartTimes(string $date, int $slotCount): array
    {
        $days = $this->getFreeStartTimesForRange($date, $date, $slotCount);

        return $days[$date];
    }

    public function isStartAvailable(string $date, string $startTime, int $slotCount): bool
    {
        $freeStarts = $this->getFreeStartTimes($date, $slotCount);

        return in_array($startTime, $freeStarts, true);
    }

    public function getFreeStartTimesForRange(string $fromDate, string $toDate, int $slotCount): array
    {
        $this->expiryService->releaseExpired();

        $slotTimes = $this->calendarService->getSlotTimes();
        $occupancy = $this->loadOccupancy($fromDate, $toDate);
        $bookableRange = $this->getBookableDateRange();
        $earliestStart = Carbon::now()->addHours((int) config('salon.min_notice_hours'));

        $result = [];
        $currentDate = Carbon::parse($fromDate);
        $lastDate = Carbon::parse($toDate);

        while ($currentDate->lte($lastDate)) {
            $dateKey = $currentDate->toDateString();
            $result[$dateKey] = [];

            // Datumi u obliku Y-m-d mogu da se porede kao tekst
            $isBookable = ($dateKey >= $bookableRange['from'] && $dateKey <= $bookableRange['to']);
            $isClosed = isset($occupancy['closed'][$dateKey]);

            if ($isBookable && !$isClosed) {
                $occupiedTimes = [];

                if (isset($occupancy['occupied'][$dateKey])) {
                    $occupiedTimes = $occupancy['occupied'][$dateKey];
                }

                $result[$dateKey] = $this->findFreeStarts($dateKey, $slotTimes, $occupiedTimes, $slotCount, $earliestStart);
            }

            $currentDate->addDay();
        }

        return $result;
    }

    private function findFreeStarts(string $date, array $slotTimes, array $occupiedTimes, int $slotCount, Carbon $earliestStart): array
    {
        $freeStarts = [];
        $lastStartIndex = count($slotTimes) - $slotCount;

        for ($startIndex = 0; $startIndex <= $lastStartIndex; $startIndex++) {
            $startTime = $slotTimes[$startIndex];
            $isFree = true;

            for ($offset = 0; $offset < $slotCount; $offset++) {
                $coveredTime = $slotTimes[$startIndex + $offset];

                if (isset($occupiedTimes[$coveredTime])) {
                    $isFree = false;
                    break;
                }
            }

            if (!$isFree) {
                continue;
            }

            $startMoment = Carbon::parse($date . ' ' . $startTime);

            if ($startMoment->lt($earliestStart)) {
                continue;
            }

            $freeStarts[] = $startTime;
        }

        return $freeStarts;
    }

    private function loadOccupancy(string $fromDate, string $toDate): array
    {
        $closed = [];
        $occupied = [];

        foreach (ClosedDay::whereBetween('date', [$fromDate, $toDate])->get() as $closedDay) {
            $closed[$closedDay->date] = true;
        }

        foreach (BlockedSlot::whereBetween('date', [$fromDate, $toDate])->get() as $blockedSlot) {
            $occupied[$blockedSlot->date][$blockedSlot->start_time] = true;
        }

        foreach (ReservationSlot::whereBetween('date', [$fromDate, $toDate])->get() as $reservationSlot) {
            $occupied[$reservationSlot->date][$reservationSlot->start_time] = true;
        }

        return [
            'closed' => $closed,
            'occupied' => $occupied,
        ];
    }
}
