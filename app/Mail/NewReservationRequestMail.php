<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Services\ReservationSummaryService;
use App\Support\PublicUrl;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Mejl adminu: novi zahtev za termin
class NewReservationRequestMail extends Mailable
{
    public array $summary;

    public function __construct(public Reservation $reservation)
    {
        $this->summary = app(ReservationSummaryService::class)->build($reservation);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Novi zahtev za termin: ' . $this->summary['name']
                . ' - ' . $this->summary['date_label'] . ' u ' . $this->summary['start_time'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-request',
            text: 'emails.new-request-text',
            with: [
                // Link samo otvara rezervaciju u kalendaru, nista ne potvrdjuje sam
                'calendarUrl' => PublicUrl::route('admin.calendar', ['reservation' => $this->reservation->id]),
                'salon' => config('salon_contact'),
            ],
        );
    }
}
