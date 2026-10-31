<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Reservation;
use App\Services\CalendarService;
use App\Services\CartService;
use App\Services\ReservationNotifier;
use App\Services\ReservationService;
use App\Services\TurnstileService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private const WEEKDAY_NAMES = ['Nedelja', 'Ponedeljak', 'Utorak', 'Sreda', 'Četvrtak', 'Petak', 'Subota'];
    private const MONTH_NAMES = ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul',
        'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'];

    public function __construct(
        private ReservationService $reservationService,
        private ReservationNotifier $reservationNotifier,
        private CartService $cartService,
        private TurnstileService $turnstileService,
        private CalendarService $calendarService
    ) {}

    // Slanje zahteva (JSON poziv iz stranice korpe)
    public function store(StoreBookingRequest $request)
    {
        $data = $request->validated();

        // Zamka za botove: ljudi ne vide ovo polje. Botu odgovaramo "uspesno" da ne nauci sta ga odaje.
        if ($request->filled('website')) {
            return response()->json(['redirect' => route('landing')]);
        }

        $turnstileToken = $request->input('cf-turnstile-response');

        if (!is_string($turnstileToken)) {
            $turnstileToken = null;
        }

        if (!$this->turnstileService->verify($turnstileToken, $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile' => __('messages.booking_turnstile_failed'),
            ]);
        }

        $reservation = $this->reservationService->createFromCart($data);

        // Zahtev je poslat: korpa se prazni, a stranica "Zahtev je primljen" cita ID iz sesije
        $this->cartService->clear();
        session()->put('last_reservation_id', $reservation->id);

        // Mejl adminu (ako slanje ne uspe, zahtev ostaje upisan, a greska ide u log)
        $this->reservationNotifier->notifyAdminAboutNewRequest($reservation);

        return response()->json(['redirect' => route('booking.done')]);
    }

    // Stranica "Zahtev je primljen"
    public function done()
    {
        $reservationId = session('last_reservation_id');

        if ($reservationId === null) {
            return redirect()->route('landing');
        }

        $reservation = Reservation::with('items')->find($reservationId);

        if ($reservation === null) {
            return redirect()->route('landing');
        }

        $slotMinutes = (int) config('salon.slot_minutes');
        $endTime = $this->calendarService->addMinutes($reservation->start_time, $reservation->slot_count * $slotMinutes);
        $date = Carbon::parse($reservation->date);

        $whenLabel = self::WEEKDAY_NAMES[$date->dayOfWeek] . ', ' . $date->day . '. '
            . self::MONTH_NAMES[$date->month - 1] . ' ' . $date->year . '.'
            . ' u ' . $reservation->start_time . ' - ' . $endTime;

        $priceLabel = 'Na upit';

        if ($reservation->price !== null) {
            $priceLabel = number_format((float) $reservation->price, 0, ',', '.') . ' RSD';
        }

        return view('booking.done', [
            'reservation' => $reservation,
            'whenLabel' => $whenLabel,
            'durationLabel' => $this->formatDuration($reservation->duration_minutes),
            'priceLabel' => $priceLabel,
        ]);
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
