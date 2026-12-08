@extends('emails.layout')

@section('title', 'Termin nije potvrđen')

@section('content')
    <h1 style="margin:0 0 6px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.25;font-weight:normal;color:#2f4a33;">Termin nije potvrđen</h1>
    <p style="margin:0 0 22px;color:#5b6652;">{{ $summary['name'] }}, hvala na zahtevu. Nažalost, ovaj termin ne možemo da potvrdimo.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:22px;">
        @include('emails.partials.row', ['label' => 'Traženi termin', 'value' => $summary['date_label'] . ', ' . $summary['time_label']])
        @if (count($summary['item_lines']) > 0)
            @include('emails.partials.row', ['label' => 'Usluge', 'value' => implode("\n", $summary['item_lines'])])
        @endif
    </table>

    @include('emails.partials.reason', ['reason' => $reason])

    <p style="margin:0 0 16px;">Biće nam drago da izaberete drugi termin.</p>

    @include('emails.partials.button', ['url' => $bookingUrl, 'label' => 'Izaberite drugi termin'])

    <p style="margin:0;font-size:13px;color:#6b7660;">
        Za dogovor nam se možete javiti i na {{ $salon['phone'] }} ili na Instagramu {{ $salon['instagram'] }}.
    </p>
@endsection
