@extends('layouts.client')

@section('title', 'Zahtev je primljen - Jelena Beauty')

@section('content')

    @include('partials.site-header')

    <main class="cart-page">
        <div class="container">
            <div class="booking-done">
                <div class="booking-done__icon" aria-hidden="true">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <h1 class="section-title">Zahtev je primljen</h1>

                <p class="booking-done__lead">
                    Salon će pregledati zahtev i potvrditi termin. Obaveštenje šaljemo na
                    <strong>{{ $reservation->email }}</strong>.
                </p>

                {{-- Isti izgled kao pregled u korpi --}}
                <div class="cart-summary booking-done__card">
                    <dl class="cart-summary__rows">
                        <div>
                            <dt>Termin</dt>
                            <dd>{{ $whenLabel }}</dd>
                        </div>
                        <div>
                            <dt>Ukupno trajanje</dt>
                            <dd>{{ $durationLabel }}</dd>
                        </div>
                        <div class="cart-summary__total">
                            <dt>Ukupna cena</dt>
                            <dd>{{ $priceLabel }}</dd>
                        </div>
                    </dl>

                    <h2 class="booking-done__subtitle">Usluge</h2>

                    <ul class="booking-done__items">
                        @foreach ($reservation->items as $item)
                            <li>
                                <span>{{ $item->service_name }}</span>
                                @if ($item->options_text != null)
                                    <span class="booking-done__options">{{ $item->options_text }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="booking-done__hold">
                    Termin je rezervisan za vas dok salon ne potvrdi zahtev. Ako salon ima pitanja,
                    javiće vam se putem kanala koji ste izabrali.
                </p>

                <a href="{{ route('landing') }}" class="btn btn--solid">Nazad na početnu</a>
            </div>
        </div>
    </main>

    @include('partials.site-footer')
@endsection
