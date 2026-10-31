@extends('emails.layout')

@section('title', 'Vaš termin je potvrđen')

@section('content')
    <h1 style="margin:0 0 6px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.25;font-weight:normal;color:#2f4a33;">Vaš termin je potvrđen</h1>
    <p style="margin:0 0 22px;color:#5b6652;">{{ $summary['name'] }}, jedva čekamo da Vas vidimo.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:22px;">
        @include('emails.partials.row', ['label' => 'Termin', 'value' => $summary['date_label'] . ', ' . $summary['time_label']])
        @include('emails.partials.row', ['label' => 'Ukupno trajanje', 'value' => $summary['duration_label']])
        @include('emails.partials.row', ['label' => 'Usluge', 'value' => implode("\n", $summary['item_lines'])])
        @include('emails.partials.row', ['label' => 'Cena', 'value' => $summary['price_label']])
    </table>

    @if ($summary['on_request'])
        <p style="margin:0 0 22px;color:#5b6652;">Cena nije unapred određena i dogovara se u salonu.</p>
    @endif

    <h2 style="margin:0 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:18px;font-weight:normal;color:#2f4a33;">Gde nas nalazite</h2>
    <p style="margin:0 0 22px;">
        {{ $salon['address'] }}<br>
        Telefon: {{ $salon['phone'] }}<br>
        Instagram: {{ $salon['instagram'] }}<br>
        Radno vreme: {{ $salon['hours'] }}
    </p>

    <p style="margin:0;font-size:13px;color:#6b7660;">
        Ako ne možete da dođete u zakazano vreme, javite nam se što pre na telefon ili Instagram.
    </p>
@endsection
