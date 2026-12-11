@extends('errors.layout')

@section('title', 'Fajl je prevelik')
@section('code', '413')
@section('heading', 'Fajl je prevelik')
@section('text', 'Poslati fajl je veći nego što server prima. Ako ste dodavali sliku, vratite se i izaberite manju (do 10 MB).')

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
