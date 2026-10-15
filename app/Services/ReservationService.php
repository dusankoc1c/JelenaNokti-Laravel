<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(
        private CalendarService $calendarService,
        private AvailabilityService $availabilityService,
        private CartService $cartService
    ) {}

    // Rucno upisivanje termina (admin): odmah je potvrdjeno
    public function createManual(array $data): Reservation
    {
        $date = $data['date'];
        $startTime = $data['start_time'];
        $slotCount = (int) $data['slot_count'];
        $slotMinutes = (int) config('salon.slot_minutes');

        $slotTimes = $this->calendarService->getSlotTimes();
        $startIndex = array_search($startTime, $slotTimes, true);

        if ($startIndex === false) {
            throw ValidationException::withMessages([
                'start_time' => __('messages.calendar_invalid_time'),
            ]);
        }

        // Rezervacija ne sme da zadje preko kraja radnog vremena
        if ($startIndex + $slotCount > count($slotTimes)) {
            throw ValidationException::withMessages([
                'slot_count' => __('messages.reservation_out_of_hours'),
            ]);
        }

        if ($this->calendarService->isDayClosed($date)) {
            throw ValidationException::withMessages([
                'date' => __('messages.reservation_day_closed'),
            ]);
        }

        $neededTimes = array_slice($slotTimes, $startIndex, $slotCount);

        $this->assertSlotsFree($date, $neededTimes);

        $title = $this->getOptional($data, 'title');
        if ($title === null) {
            $title = '';
        }

        $price = $this->getOptional($data, 'price');
        $durationMinutes = $slotCount * $slotMinutes;

        try {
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
                    'duration_minutes' => $durationMinutes,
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
        } catch (UniqueConstraintViolationException $exception) {
            // Duplirani termin u reservation_slots: neko je u medjuvremenu zauzeo termin
            throw ValidationException::withMessages([
                'start_time' => __('messages.reservation_slot_taken', ['time' => $startTime]),
            ]);
        }
    }

    // Zahtev klijenta za usluge iz korpe: upisuje se kao "na cekanju" i drzi termine
    public function createFromCart(array $data): Reservation
    {
        $lines = $this->cartService->getLines();

        if (count($lines) == 0) {
            throw ValidationException::withMessages([
                'cart' => __('messages.booking_cart_empty'),
            ]);
        }

        // Trajanje se racuna iz korpe na serveru, ne veruje se onome sto salje browser
        $summary = $this->cartService->getSummary($lines);
        $slotCount = $this->availabilityService->getSlotCountForMinutes($summary['minutes']);

        $date = $data['date'];
        $startTime = $data['start_time'];
        $name = trim($data['name']);
        $phone = trim($data['phone']);
        $email = strtolower(trim($data['email']));
        $note = $this->getOptional($data, 'note');

        $this->assertUnderContactLimit($email, $phone);

        // Ista provera koju je klijent video u kalendaru (usput oslobadja istekle zahteve)
        if (!$this->availabilityService->isStartAvailable($date, $startTime, $slotCount)) {
            throw ValidationException::withMessages([
                'start_time' => __('messages.booking_slot_unavailable'),
            ]);
        }

        $slotTimes = $this->calendarService->getSlotTimes();
        $startIndex = array_search($startTime, $slotTimes, true);

        if ($startIndex === false) {
            throw ValidationException::withMessages([
                'start_time' => __('messages.booking_slot_unavailable'),
            ]);
        }

        $neededTimes = array_slice($slotTimes, $startIndex, $slotCount);
        $holdHours = (int) config('salon.pending_hold_hours');

        try {
            return DB::transaction(function () use ($lines, $summary, $slotCount, $date, $startTime, $name, $phone, $email, $note, $neededTimes, $holdHours) {
                $reservation = Reservation::create([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'note' => $note,
                    'date' => $date,
                    'start_time' => $startTime,
                    'slot_count' => $slotCount,
                    'duration_minutes' => $summary['minutes'],
                    'price' => $summary['price'],
                    'status' => Reservation::STATUS_PENDING,
                    'source' => 'client',
                    'expires_at' => now()->addHours($holdHours),
                ]);

                // Snimak usluga: cena i trajanje ostaju isti i kad admin kasnije izmeni katalog
                foreach ($lines as $line) {
                    $optionsText = $line['options_text'];

                    if ($optionsText === '') {
                        $optionsText = null;
                    }

                    $reservation->items()->create([
                        'service_id' => $line['service']->id,
                        'service_name' => $line['service']->name,
                        'options_text' => $optionsText,
                        'price' => $line['price'],
                        'duration_minutes' => $line['minutes'],
                    ]);
                }

                foreach ($neededTimes as $time) {
                    ReservationSlot::create([
                        'reservation_id' => $reservation->id,
                        'date' => $date,
                        'start_time' => $time,
                    ]);
                }

                return $reservation;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Neko je zauzeo isti termin u istoj sekundi
            throw ValidationException::withMessages([
                'start_time' => __('messages.booking_slot_unavailable'),
            ]);
        }
    }

    // Otkazivanje (admin ili klijent). Rezervacija ostaje u bazi, a termini se oslobadjaju.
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

    // Isti email ili telefon ne moze da ima vise od dozvoljenog broja aktivnih zahteva
    private function assertUnderContactLimit(string $email, string $phone): void
    {
        $limit = (int) config('salon.max_active_per_contact');
        $today = Carbon::today()->toDateString();

        $count = Reservation::active()
            ->where('date', '>=', $today)
            ->where(function ($query) use ($email, $phone) {
                $query->where('email', $email)->orWhere('phone', $phone);
            })
            ->count();

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'email' => __('messages.booking_too_many_active'),
            ]);
        }
    }

    // Baca gresku ako je bilo koji od termina zatvoren ili vec zauzet
    private function assertSlotsFree(string $date, array $times): void
    {
        $blockedSlot = BlockedSlot::where('date', $date)
            ->whereIn('start_time', $times)
            ->orderBy('start_time')
            ->first();

        if ($blockedSlot !== null) {
            throw ValidationException::withMessages([
                'start_time' => __('messages.reservation_slot_blocked', ['time' => $blockedSlot->start_time]),
            ]);
        }

        $takenSlot = ReservationSlot::where('date', $date)
            ->whereIn('start_time', $times)
            ->orderBy('start_time')
            ->first();

        if ($takenSlot !== null) {
            throw ValidationException::withMessages([
                'start_time' => __('messages.reservation_slot_taken', ['time' => $takenSlot->start_time]),
            ]);
        }
    }

    // Vraca vrednost iz niza ili null ako je prazna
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
}
