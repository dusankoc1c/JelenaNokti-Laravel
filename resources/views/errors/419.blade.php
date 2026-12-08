@extends('errors.layout')

@section('title', 'Stranica je istekla')
@section('code', '419')
@section('heading', 'Stranica je istekla')
@section('text', 'Stranica je bila otvorena dugo, pa je iz bezbednosnih razloga istekla. Vratite se, osvežite stranicu i pokušajte ponovo.')

@php
    // "Nazad" vodi samo na stranicu ovog sajta (adresa sa drugog sajta se ignorise)
    $backUrl = url()->previous();

    if (parse_url($backUrl, PHP_URL_HOST) !== request()->getHost()) {
        $backUrl = url('/');
    }
@endphp

@section('actions')
    <a href="{{ $backUrl }}" class="btn btn--solid">Vrati se nazad</a>
    <a href="{{ url('/') }}" class="btn btn--outline">Na početnu stranicu</a>
@endsection
