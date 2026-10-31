Novi zahtev za termin
=====================

Klijent: {!! $summary['name'] !!}
Termin: {!! $summary['date_label'] !!}, {!! $summary['time_label'] !!}
Ukupno trajanje: {!! $summary['duration_label'] !!}
Usluge:
@foreach ($summary['item_lines'] as $itemLine)
  - {!! $itemLine !!}
@endforeach
Cena: {!! $summary['price_label'] !!}
@if ($summary['contact_label'] != '')
Kontakt: {!! $summary['contact_label'] !!}
@endif
@if ($summary['email'] != '')
Email: {!! $summary['email'] !!}
@endif
@if ($summary['note'] != '')
Napomena: {!! $summary['note'] !!}
@endif

Otvori u kalendaru: {{ $calendarUrl }}

U kalendaru možeš da odobriš zahtev ili da ga ukloniš. Ako imaš nedoumice, javi se klijentu na izabrani kanal kontakta.
