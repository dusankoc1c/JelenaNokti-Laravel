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
    // dok ga admin ne odobri ili ukloni (zahtev ne istice sam od sebe)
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
        $email = strtolower(trim($data['email']));
        $note = $this->getOptional($data, 'note');
        $contactMethod = $data['contact_method'];
        $contactValue = $data['contact_value'];

        // Telefon se upisuje samo ako je klijent izabrao kanal koji ide preko broja
        $phone = null;

        if (in_array($contactMethod, Reservation::PHONE_CONTACT_METHODS, true)) {
            $phone = $contactValue;
        }

        $this->assertUnderContactLimit($email, $contactValue);

        // Ista provera koju je klijent video u kalendaru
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

        try {
            return DB::transaction(function () use ($lines, $summary, $slotCount, $date, $startTime, $name, $phone, $email, $contactMethod, $contactValue, $note, $neededTimes) {
                $reservation = Reservation::create([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'contact_method' => $contactMethod,
                    'contact_value' => $contactValue,
                    'note' => $note,
                    'date' => $date,
                    'start_time' => $startTime,
                    'slot_count' => $slotCount,
                    'duration_minutes' => $summary['minutes'],
                    'price' => $summary['price'],
                    'status' => Reservation::STATUS_PENDING,
                    'source' => 'client',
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

    // Admin odobrava zahtev na cekanju: postaje potvrdjen, a termini ostaju zauzeti.
    // Konacna cena je opciona: ako je admin ne upise, usluga "Na upit" ostaje "Na upit".
    public function approve(Reservation $reservation, $finalPrice): Reservation
    {
        return DB::transaction(function () use ($reservation, $finalPrice) {
            // Ponovo se cita iz baze, da dva klika ili dva taba ne obrade isti zahtev dva puta
            $current = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            if ($current === null || $current->status !== Reservation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'reservation' => __('messages.reservation_not_pending'),
                ]);
            }

            $price = $current->price;

            if ($finalPrice !== null && $finalPrice !== '') {
                $price = $finalPrice;
            }

            $current->update([
                'status' => Reservation::STATUS_CONFIRMED,
                'price' => $price,
            ]);

            return $current;
        });
    }

    // Admin uklanja zahtev na cekanju: termini se oslobadjaju, a zapis ostaje u bazi kao odbijen.
    // Poruka (nije obavezna) se cuva i salje klijentu u mejlu, ako admin to izabere.
    public function reject(Reservation $reservation, ?string $reason = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $reason) {
            $current = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            if ($current === null || $current->status !== Reservation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'reservation' => __('messages.reservation_not_pending'),
                ]);
            }

            $current->update([
                'status' => Reservation::STATUS_REJECTED,
                'cancelled_by' => 'admin',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            // Brisanje redova oslobadja termine
            ReservationSlot::where('reservation_id', $current->id)->delete();

            return $current;
        });
    }

    // Otkazivanje (admin ili klijent). Rezervacija ostaje u bazi, a termini se oslobadjaju.
    public function cancel(Reservation $reservation, string $cancelledBy, ?string $reason): Reservation
    {
        return DB::transaction(function () use ($reservation, $cancelledBy, $reason) {
            // Ponovo se cita iz baze (zakljucano), da se otkazivanje i odobravanje ne preklope
            $current = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            if ($current === null || !in_array($current->status, Reservation::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'reservation' => __('messages.reservation_not_active'),
                ]);
            }

            $current->update([
                'status' => Reservation::STATUS_CANCELLED,
                'cancelled_by' => $cancelledBy,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            // Brisanje redova oslobadja termine
            ReservationSlot::where('reservation_id', $current->id)->delete();

            return $current;
        });
    }

    // Isti email ili isti kontakt (broj ili Instagram ime) ne moze da ima vise od
    // dozvoljenog broja aktivnih zahteva
    private function assertUnderContactLimit(string $email, string $contactValue): void
    {
        $limit = (int) config('salon.max_active_per_contact');
        $today = Carbon::today()->toDateString();

        $count = Reservation::active()
            ->where('date', '>=', $today)
            ->where(function ($query) use ($email, $contactValue) {
                $query->where('email', $email)->orWhere('contact_value', $contactValue);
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
