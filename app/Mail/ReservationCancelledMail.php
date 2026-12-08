<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Services\ReservationSummaryService;
use App\Support\PublicUrl;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Mejl klijentu: salon je otkazao potvrdjen termin (uz razlog, ako ga admin upise)
class ReservationCancelledMail extends Mailable
{
    public array $summary;

    public function __construct(public Reservation $reservation)
    {
        $this->summary = app(ReservationSummaryService::class)->build($reservation);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Termin je otkazan: ' . $this->summary['date_label'] . ' u ' . $this->summary['start_time'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservation-cancelled',
            text: 'emails.reservation-cancelled-text',
            with: [
                'salon' => config('salon_contact'),
                'reason' => $this->reservation->cancel_reason,
                'bookingUrl' => PublicUrl::route('landing') . '#usluge',
            ],
        );
    }
}
