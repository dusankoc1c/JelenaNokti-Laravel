<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\ClosedDay;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalendarService
{
    private const WEEKDAY_NAMES = ['Pon', 'Uto', 'Sre', 'Čet', 'Pet', 'Sub', 'Ned'];
    private const MONTH_NAMES = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec'];

    public function __construct(private ReservationExpiryService $expiryService)
    {}

    public function getSlotTimes(): array
    {
        $step = (int) config('salon.slot_minutes');
        $minutes = $this->toMinutes(config('salon.opening_time'));
        $endMinutes = $this->toMinutes(config('salon.closing_time'));
        $times = [];

        while ($minutes < $endMinutes) {
            $times[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $minutes += $step;
        }

        return $times;
    }

    public function getWeekStart(?string $dateInput): Carbon
    {
        $date = Carbon::today();

        if ($dateInput !== null) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $dateInput);

                if ($parsed !== false && $parsed->format('Y-m-d') === $dateInput) {
                    $date = $parsed->startOfDay();
                }
            } catch (\Exception $exception) {
                $date = Carbon::today();
            }
        }

        return $date->copy()->startOfWeek(Carbon::MONDAY);
    }

    public function getWeekLabel(Carbon $weekStart): string
    {
        $weekEnd = $weekStart->copy()->addDays(6);

        return $weekStart->day . '. ' . self::MONTH_NAMES[$weekStart->month - 1]
            . ' - '
            . $weekEnd->day . '. ' . self::MONTH_NAMES[$weekEnd->month - 1] . ' ' . $weekEnd->year;
    }

    // Rezervacija koju treba otvoriti iz linka (?reservation=ID).
    // U kalendaru se vide samo aktivne (na cekanju ili potvrdjene), pa se druge ignorisu.
    public function findActiveReservation($input): ?Reservation
    {
        if (!is_string($input) || !ctype_digit($input)) {
            return null;
        }

        return Reservation::active()->find((int) $input);
    }

    public function getWeek(Carbon $weekStart): array
    {
        $this->expiryService->releaseExpired();

        $fromDate = $weekStart->toDateString();

        $toDate = $weekStart->copy()->addDays(6)->toDateString();

        $closedDates = [];
        foreach (ClosedDay::whereBetween('date', [$fromDate, $toDate])->get() as $closedDay) {
            $closedDates[$closedDay->date] = true;
        }

        $blockedByDate = [];
        foreach (BlockedSlot::whereBetween('date', [$fromDate, $toDate])->get() as $blockedSlot) {
            $blockedByDate[$blockedSlot->date][$blockedSlot->start_time] = true;
        }

        $reservationsByDate = $this->getReservationsByDate($fromDate, $toDate);

        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);
            $dateKey = $date->toDateString();

            $blocked = [];
            if (isset($blockedByDate[$dateKey])) {
                $blocked = $blockedByDate[$dateKey];
            }

            $reservations = [];
            if (isset($reservationsByDate[$dateKey])) {
                $reservations = $reservationsByDate[$dateKey];
            }

            $days[] = [
                'date' => $dateKey,
                'weekday_label' => self::WEEKDAY_NAMES[$i],
                'date_label' => $date->day . '. ' . self::MONTH_NAMES[$date->month - 1],
                'is_today' => $date->isToday(),
                'is_past' => $date->lt(Carbon::today()),
                'is_closed' => isset($closedDates[$dateKey]),
                'blocked' => $blocked,
                'reservations' => $reservations,
            ];
        }

        return $days;
    }

    public function setSlotsBlocked(string $date, string $fromTime, string $toTime, bool $blocked): void
    {
        $times = $this->getSlotTimes();
        $fromIndex = array_search($fromTime, $times, true);
        $toIndex = array_search($toTime, $times, true);

        if ($fromIndex === false || $toIndex === false) {
            throw ValidationException::withMessages([
                'from' => __('messages.calendar_invalid_time'),
            ]);
        }

        if ($fromIndex > $toIndex) {
            $swap = $fromIndex;
            $fromIndex = $toIndex;
            $toIndex = $swap;
        }

        $selectedTimes = array_slice($times, $fromIndex, $toIndex - $fromIndex + 1);

        if ($blocked) {
            $occupiedSlot = ReservationSlot::where('date', $date)
                ->whereIn('start_time', $selectedTimes)
                ->with('reservation')
                ->orderBy('start_time')
                ->first();

            if ($occupiedSlot !== null) {
                throw ValidationException::withMessages([
                    'from' => __('messages.calendar_slot_has_reservation', [
                        'time' => $occupiedSlot->start_time,
                        'name' => $occupiedSlot->reservation->name,
                    ]),
                ]);
            }
        }

        DB::transaction(function () use ($date, $selectedTimes, $blocked) {
            if ($blocked) {
                foreach ($selectedTimes as $time) {
                    BlockedSlot::firstOrCreate(['date' => $date, 'start_time' => $time]);
                }
            } else {
                BlockedSlot::where('date', $date)->whereIn('start_time', $selectedTimes)->delete();
            }
        });
    }

    public function setDayClosed(string $date, bool $closed): void
    {
        if ($closed) {
            $reservationCount = Reservation::active()->where('date', $date)->count();

            if ($reservationCount > 0) {
                throw ValidationException::withMessages([
                    'date' => __('messages.calendar_day_has_reservations', ['count' => $reservationCount]),
                ]);
            }

            ClosedDay::firstOrCreate(['date' => $date]);
        } else {
            ClosedDay::where('date', $date)->delete();
        }
    }

    public function isDayClosed(string $date): bool
    {
        return ClosedDay::where('date', $date)->exists();
    }

    public function toMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return ((int) $parts[0] * 60) + ((int) $parts[1]);
    }

    // addMinutes('14:30', 90) vraca '16:00'
    public function addMinutes(string $time, int $minutes): string
    {
        $total = $this->toMinutes($time) + $minutes;

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }

    // Aktivne rezervacije za opseg datuma, spremne za prikaz (red u mrezi, trajanje, tekstovi)
    private function getReservationsByDate(string $fromDate, string $toDate): array
    {
        $slotTimes = $this->getSlotTimes();
        $slotMinutes = (int) config('salon.slot_minutes');
        $result = [];

        $reservations = Reservation::active()
            ->whereBetween('date', [$fromDate, $toDate])
            ->with('items')
            ->orderBy('start_time')
            ->get();

        foreach ($reservations as $reservation) {
            $startIndex = array_search($reservation->start_time, $slotTimes, true);

            if ($startIndex === false) {
                continue;
            }

            $titles = [];
            $itemLines = [];

            foreach ($reservation->items as $item) {
                $titles[] = $item->service_name;

                // Red za detalje: "Gel lak (Duzina: duga) - 1.500 RSD" (cene samo za online zahteve)
                if ($item->service_name === '') {
                    continue;
                }

                $line = $item->service_name;

                if ($item->options_text !== null && $item->options_text !== '') {
                    $line = $line . ' (' . $item->options_text . ')';
                }

                if ($reservation->source === 'client') {
                    if ($item->price === null) {
                        $line = $line . ' - Na upit';
                    } else {
                        $line = $line . ' - ' . number_format((float) $item->price, 0, ',', '.') . ' RSD';
                    }
                }

                $itemLines[] = $line;
            }

            $title = implode(', ', $titles);

            $endTime = $this->addMinutes($reservation->start_time, $reservation->slot_count * $slotMinutes);

            // Cena "Na upit": online zahtev u kome neka usluga nema cenu. Admin je upisuje pri odobravanju.
            $needsPrice = ($reservation->price === null && $reservation->source === 'client');

            $priceLabel = '';
            if ($reservation->price !== null) {
                $priceLabel = number_format((float) $reservation->price, 0, ',', '.') . ' RSD';
            } elseif ($needsPrice) {
                $priceLabel = 'Na upit';
            }

            $statusLabel = 'Potvrđeno';
            if ($reservation->status === Reservation::STATUS_PENDING) {
                $statusLabel = 'Čeka potvrdu';
            }

            $sourceLabel = 'Online zahtev';
            if ($reservation->source === 'admin') {
                $sourceLabel = 'Upisano ručno';
            }

            $date = Carbon::parse($reservation->date);
            $dateLabel = self::WEEKDAY_NAMES[$date->dayOfWeekIso - 1] . ' '
                . $date->day . '. ' . self::MONTH_NAMES[$date->month - 1];

            $result[$reservation->date][] = [
                'id' => $reservation->id,
                'row' => $startIndex + 2,
                'slot_count' => $reservation->slot_count,
                'status' => $reservation->status,
                'name' => $reservation->name,
                'title' => $title,
                'start_time' => $reservation->start_time,
                'end_time' => $endTime,
                'payload' => [
                    'id' => $reservation->id,
                    'name' => $reservation->name,
                    'phone' => $reservation->phone,
                    'email' => $reservation->email,
                    'contact_label' => $reservation->contact_label,
                    'note' => $reservation->note,
                    'title' => $title,
                    'items_text' => implode("\n", $itemLines),
                    'when' => $dateLabel . ', ' . $reservation->start_time . ' - ' . $endTime,
                    'price_label' => $priceLabel,
                    'needs_price' => $needsPrice,
                    'status' => $reservation->status,
                    'status_label' => $statusLabel,
                    'source_label' => $sourceLabel,
                    'can_notify' => app(ReservationNotifier::class)->canNotifyAboutChange($reservation),
                ],
            ];
        }

        return $result;
    }
}

