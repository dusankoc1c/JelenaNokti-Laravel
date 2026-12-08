<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Services\ReservationSummaryService;
use App\Support\PublicUrl;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Mejl klijentu: zahtev za termin nije prihvacen (uz poruku salona, ako je admin upise)
class ReservationRejectedMail extends Mailable
{
    public array $summary;

    public function __construct(public Reservation $reservation)
    {
        $this->summary = app(ReservationSummaryService::class)->build($reservation);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Termin nije potvrđen: ' . $this->summary['date_label'] . ' u ' . $this->summary['start_time'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservation-rejected',
            text: 'emails.reservation-rejected-text',
            with: [
                'salon' => config('salon_contact'),
                'reason' => $this->reservation->cancel_reason,
                'bookingUrl' => PublicUrl::route('landing') . '#usluge',
            ],
        );
    }
}
