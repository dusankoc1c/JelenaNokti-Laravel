<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Services\ReservationSummaryService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Mejl klijentu: termin je potvrdjen
class ReservationApprovedMail extends Mailable
{
    public array $summary;

    public function __construct(public Reservation $reservation)
    {
        $this->summary = app(ReservationSummaryService::class)->build($reservation);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Vaš termin je potvrđen: ' . $this->summary['date_label'] . ' u ' . $this->summary['start_time'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservation-approved',
            text: 'emails.reservation-approved-text',
            with: [
                'salon' => config('salon_contact'),
            ],
        );
    }
}
