Termin je otkazan
=================

{!! $summary['name'] !!}, žao nam je, ali morali smo da otkažemo Vaš termin.

Otkazan termin: {!! $summary['date_label'] !!}, {!! $summary['time_label'] !!}
@if (count($summary['item_lines']) > 0)
Usluge:
@foreach ($summary['item_lines'] as $itemLine)
  - {!! $itemLine !!}
@endforeach
@endif
@if ($reason !== null && $reason !== '')

Poruka salona:
{!! $reason !!}
@endif

Izvinite zbog promene. Novi termin možete izabrati na sajtu:
{!! $bookingUrl !!}

Za dogovor nam se možete javiti i na {!! $salon['phone'] !!} ili na Instagramu {!! $salon['instagram'] !!}.
