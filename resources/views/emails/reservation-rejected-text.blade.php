Termin nije potvrđen
====================

{!! $summary['name'] !!}, hvala na zahtevu. Nažalost, ovaj termin ne možemo da potvrdimo.

Traženi termin: {!! $summary['date_label'] !!}, {!! $summary['time_label'] !!}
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

Biće nam drago da izaberete drugi termin:
{!! $bookingUrl !!}

Za dogovor nam se možete javiti i na {!! $salon['phone'] !!} ili na Instagramu {!! $salon['instagram'] !!}.
