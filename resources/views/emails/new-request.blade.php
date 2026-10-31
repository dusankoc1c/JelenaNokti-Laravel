@extends('emails.layout')

@section('title', 'Novi zahtev za termin')

@section('content')
    <h1 style="margin:0 0 6px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.25;font-weight:normal;color:#2f4a33;">Novi zahtev za termin</h1>
    <p style="margin:0 0 22px;color:#5b6652;">Zahtev je stigao preko sajta i čeka tvoju odluku.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:26px;">
        @include('emails.partials.row', ['label' => 'Klijent', 'value' => $summary['name']])
        @include('emails.partials.row', ['label' => 'Termin', 'value' => $summary['date_label'] . ', ' . $summary['time_label']])
        @include('emails.partials.row', ['label' => 'Ukupno trajanje', 'value' => $summary['duration_label']])
        @include('emails.partials.row', ['label' => 'Usluge', 'value' => implode("\n", $summary['item_lines'])])
        @include('emails.partials.row', ['label' => 'Cena', 'value' => $summary['price_label']])

        @if ($summary['contact_label'] != '')
            @include('emails.partials.row', ['label' => 'Kontakt', 'value' => $summary['contact_label']])
        @endif

        @if ($summary['email'] != '')
            @include('emails.partials.row', ['label' => 'Email', 'value' => $summary['email']])
        @endif

        @if ($summary['note'] != '')
            @include('emails.partials.row', ['label' => 'Napomena', 'value' => $summary['note']])
        @endif
    </table>

    <p style="margin:0 0 26px;">
        <a href="{{ $calendarUrl }}" style="display:inline-block;padding:13px 26px;background-color:#2f4a33;color:#ffffff;font-weight:bold;text-decoration:none;">Otvori u kalendaru</a>
    </p>

    <p style="margin:0 0 6px;font-size:13px;color:#6b7660;">
        U kalendaru možeš da odobriš zahtev ili da ga ukloniš. Ako imaš nedoumice, javi se klijentu na izabrani kanal kontakta.
    </p>
    <p style="margin:0;font-size:12px;color:#8a937f;word-break:break-all;">
        Ako dugme ne radi, otvori ovu adresu: {{ $calendarUrl }}
    </p>
@endsection
