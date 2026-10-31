Vaš termin je potvrđen
======================

{!! $summary['name'] !!}, jedva čekamo da Vas vidimo.

Termin: {!! $summary['date_label'] !!}, {!! $summary['time_label'] !!}
Ukupno trajanje: {!! $summary['duration_label'] !!}
Usluge:
@foreach ($summary['item_lines'] as $itemLine)
  - {!! $itemLine !!}
@endforeach
Cena: {!! $summary['price_label'] !!}
@if ($summary['on_request'])
Cena nije unapred određena i dogovara se u salonu.
@endif

Gde nas nalazite:
{!! $salon['address'] !!}
Telefon: {!! $salon['phone'] !!}
Instagram: {!! $salon['instagram'] !!}
Radno vreme: {!! $salon['hours'] !!}

Ako ne možete da dođete u zakazano vreme, javite nam se što pre na telefon ili Instagram.
