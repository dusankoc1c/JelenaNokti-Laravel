<?php

namespace App\Services;

use App\Helpers\ContactHelper;
use App\Models\Reservation;
use Carbon\Carbon;

// Podaci za admin pocetnu: zahtevi koji cekaju potvrdu i potvrdjeni termini za narednih 7 dana
class AdminDashboardService
{
    public const AGENDA_DAYS = 7;

    private const WEEKDAY_NAMES = ['nedelja', 'ponedeljak', 'utorak', 'sreda', 'četvrtak', 'petak', 'subota'];
    private const MONTH_NAMES = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec'];
    private const MONTH_NAMES_FULL = ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul',
        'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'];

    public function __construct(
        private ReservationExpiryService $expiryService,
        private CalendarService $calendarService
    ) {}

    public function build(): array
    {
        $this->expiryService->releaseExpired();

        $today = Carbon::today();
        $lastDay = $today->copy()->addDays(self::AGENDA_DAYS - 1);

        // Najblizi termin prvi: on je najhitniji
        $pending = Reservation::where('status', Reservation::STATUS_PENDING)
            ->with('items')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $confirmed = Reservation::where('status', Reservation::STATUS_CONFIRMED)
            ->whereBetween('date', [$today->toDateString(), $lastDay->toDateString()])
            ->with('items')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $days = [];

        for ($i = 0; $i < self::AGENDA_DAYS; $i++) {
            $date = $today->copy()->addDays($i);
            $days[$date->toDateString()] = [
                'date' => $date->toDateString(),
                'label' => $this->agendaDayLabel($date),
                'is_today' => $i === 0,
                'reservations' => [],
            ];
        }

        foreach ($confirmed as $reservation) {
            $days[$reservation->date]['reservations'][] = $this->present($reservation);
        }

        $todayKey = $today->toDateString();
        $tomorrowKey = $today->copy()->addDay()->toDateString();

        return [
            'todayLabel' => ucfirst(self::WEEKDAY_NAMES[$today->dayOfWeek]) . ', ' . $today->day . '. '
                . self::MONTH_NAMES_FULL[$today->month - 1],
            'pending' => $pending->map(fn (Reservation $reservation) => $this->present($reservation))->all(),
            'days' => array_values($days),
            'counts' => [
                'pending' => $pending->count(),
                'today' => count($days[$todayKey]['reservations']),
                'tomorrow' => count($days[$tomorrowKey]['reservations']),
            ],
        ];
    }

    public function pendingCount(): int
    {
        return Reservation::where('status', Reservation::STATUS_PENDING)->count();
    }

    private function present(Reservation $reservation): array
    {
        $slotMinutes = (int) config('salon.slot_minutes');
        $endTime = $this->calendarService->addMinutes($reservation->start_time, $reservation->slot_count * $slotMinutes);
        $date = Carbon::parse($reservation->date);
        $startsAt = Carbon::parse($reservation->date . ' ' . $reservation->start_time);

        $items = [];

        foreach ($reservation->items as $item) {
            if ($item->service_name === '') {
                continue;
            }

            $options = null;

            if ($item->options_text !== null && $item->options_text !== '') {
                $options = $item->options_text;
            }

            $items[] = ['name' => $item->service_name, 'options' => $options];
        }

        // "Na upit": online zahtev u kome neka usluga nema cenu. Admin je upisuje pri potvrdi.
        $isClient = $reservation->source !== 'admin';
        $needsPrice = $reservation->price === null && $isClient;
        $priceLabel = null;

        if ($reservation->price !== null) {
            $priceLabel = number_format((float) $reservation->price, 0, ',', '.') . ' RSD';
        } elseif ($needsPrice) {
            $priceLabel = 'Na upit';
        }

        $contactText = $reservation->contact_label;

        if ($contactText === '' && $reservation->phone !== null && $reservation->phone !== '') {
            $contactText = 'Telefon: ' . $reservation->phone;
        }

        return [
            'id' => $reservation->id,
            'name' => $reservation->name,
            'day_label' => $this->relativeDayLabel($date),
            'date_label' => $date->day . '. ' . self::MONTH_NAMES[$date->month - 1],
            'start_time' => $reservation->start_time,
            'end_time' => $endTime,
            'duration_label' => $this->formatDuration((int) $reservation->duration_minutes),
            'items' => $items,
            'price_label' => $priceLabel,
            'needs_price' => $needsPrice,
            'note' => $reservation->note,
            'email' => $reservation->email,
            'contact_text' => $contactText,
            'contact_links' => ContactHelper::adminLinks($reservation->contact_method, $reservation->contact_value, $reservation->phone),
            'is_client' => $isClient,
            'is_past' => $startsAt->lt(Carbon::now()),
            // Klijent moze da dobije mejl o odbijanju ili otkazivanju
            'can_notify' => app(ReservationNotifier::class)->canNotifyAboutChange($reservation),
            'received_label' => $this->receivedLabel($reservation, $isClient),
            'calendar_url' => route('admin.calendar', ['reservation' => $reservation->id]),
        ];
    }

    private function receivedLabel(Reservation $reservation, bool $isClient): string
    {
        if (!$isClient) {
            return 'Upisano ručno';
        }

        if ($reservation->created_at === null) {
            return '';
        }

        return 'Poslato ' . $reservation->created_at->copy()->locale('sr')->diffForHumans();
    }

    // "Danas", "Sutra" ili naziv dana (npr. "Petak")
    private function relativeDayLabel(Carbon $date): string
    {
        $today = Carbon::today();

        if ($date->isSameDay($today)) {
            return 'Danas';
        }

        if ($date->isSameDay($today->copy()->addDay())) {
            return 'Sutra';
        }

        return ucfirst(self::WEEKDAY_NAMES[$date->dayOfWeek]);
    }

    private function agendaDayLabel(Carbon $date): string
    {
        $base = self::WEEKDAY_NAMES[$date->dayOfWeek] . ', ' . $date->day . '. ' . self::MONTH_NAMES[$date->month - 1];
        $relative = $this->relativeDayLabel($date);

        if ($relative === 'Danas' || $relative === 'Sutra') {
            return $relative . ' · ' . $base;
        }

        return ucfirst($base);
    }

    private function formatDuration(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return $hours . 'h ' . $minutes . ' min';
        }

        if ($hours > 0) {
            return $hours . 'h';
        }

        return $minutes . ' min';
    }
}
