<?php

namespace App\Services;

use App\Models\Reservation;
use Carbon\Carbon;

// Pretvara rezervaciju u gotove tekstove za mejl (termin, trajanje, usluge, cena, kontakt)
class ReservationSummaryService
{
    private const WEEKDAY_NAMES = ['Nedelja', 'Ponedeljak', 'Utorak', 'Sreda', 'Četvrtak', 'Petak', 'Subota'];
    private const MONTH_NAMES = ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul',
        'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'];

    public function __construct(private CalendarService $calendarService) {}

    public function build(Reservation $reservation): array
    {
        $reservation->loadMissing('items');

        $slotMinutes = (int) config('salon.slot_minutes');
        $endTime = $this->calendarService->addMinutes($reservation->start_time, $reservation->slot_count * $slotMinutes);
        $date = Carbon::parse($reservation->date);

        $dateLabel = self::WEEKDAY_NAMES[$date->dayOfWeek] . ', ' . $date->day . '. '
            . self::MONTH_NAMES[$date->month - 1] . ' ' . $date->year . '.';

        // Cena "Na upit": nijedna ukupna cena nije upisana (ili je admin nije upisao pri odobravanju)
        $onRequest = ($reservation->price === null);
        $priceLabel = 'Na upit';

        if (!$onRequest) {
            $priceLabel = $this->formatPrice($reservation->price);
        }

        $itemLines = [];

        foreach ($reservation->items as $item) {
            if ($item->service_name === '') {
                continue;
            }

            $line = $item->service_name;

            if ($item->options_text !== null && $item->options_text !== '') {
                $line = $line . ' (' . $item->options_text . ')';
            }

            if ($item->price === null) {
                $line = $line . ' - Na upit';
            } else {
                $line = $line . ' - ' . $this->formatPrice($item->price);
            }

            $itemLines[] = $line;
        }

        // Kanal koji je klijent izabrao; za stare rezervacije bez kanala vraca se telefon
        $contactLabel = $reservation->contact_label;

        if ($contactLabel === '' && $reservation->phone !== null && $reservation->phone !== '') {
            $contactLabel = 'Telefon: ' . $reservation->phone;
        }

        return [
            'name' => $reservation->name,
            'email' => $reservation->email,
            'contact_label' => $contactLabel,
            'note' => $reservation->note,
            'date_label' => $dateLabel,
            'start_time' => $reservation->start_time,
            'time_label' => $reservation->start_time . ' - ' . $endTime,
            'duration_label' => $this->formatDuration((int) $reservation->duration_minutes),
            'price_label' => $priceLabel,
            'on_request' => $onRequest,
            'item_lines' => $itemLines,
        ];
    }

    private function formatPrice($price): string
    {
        return number_format((float) $price, 0, ',', '.') . ' RSD';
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
