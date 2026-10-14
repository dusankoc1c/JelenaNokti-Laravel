@extends('layouts.client')

@section('title', 'Korpa - Jelena Beauty')

@section('content')

    @include('partials.site-header')

    <main class="cart-page">
        <div class="container">
            <h1 class="section-title cart-page__title">Vaša korpa</h1>

            @if (session('success'))
                <div class="cart-alert" role="status">{{ session('success') }}</div>
            @endif

            @if (count($lines) == 0)
                {{-- Prazna korpa --}}
                <div class="cart-empty">
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 4h2.2l2.2 10.4a1 1 0 0 0 1 .8h8.4a1 1 0 0 0 1-.76L19.6 8H6.2"/>
                        <circle cx="9.5" cy="19" r="1.2"/>
                        <circle cx="16.5" cy="19" r="1.2"/>
                    </svg>
                    <h2 class="cart-empty__title">Korpa je prazna</h2>
                    <p>Dodajte uslugu koju želite da zakažete.</p>
                    <a href="{{ route('landing') }}#usluge" class="btn btn--solid">Pogledaj usluge</a>
                </div>
            @else
                <div class="cart-layout">

                    {{-- Izabrane usluge --}}
                    <ul class="cart-list">
                        @foreach ($lines as $line)
                            <li class="cart-item" style="--item-delay: {{ $loop->index * 70 }}ms">
                                <div class="cart-item__image">
                                    @if ($line['service']->image_url != null)
                                        <img src="{{ $line['service']->image_url }}" alt="{{ $line['service']->name }}"
                                             loading="lazy" decoding="async">
                                    @else
                                        <div class="placeholder"></div>
                                    @endif
                                </div>

                                <div class="cart-item__info">
                                    <h2 class="cart-item__name">{{ $line['service']->name }}</h2>

                                    @if ($line['options_text'] != '')
                                        <p class="cart-item__options">{{ $line['options_text'] }}</p>
                                    @endif

                                    <p class="cart-item__duration">{{ $line['duration_label'] }}</p>
                                </div>

                                <div class="cart-item__side">
                                    <span class="cart-item__price">{{ $line['price_label'] }}</span>

                                    <form method="POST" action="{{ route('cart.destroy', $line['service']->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cart-item__remove"
                                                aria-label="Ukloni {{ $line['service']->name }} iz korpe">
                                            Ukloni
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    {{-- Pregled --}}
                    <aside class="cart-summary">
                        <h2 class="cart-summary__title">Pregled</h2>

                        <dl class="cart-summary__rows">
                            <div>
                                <dt>Broj usluga</dt>
                                <dd>{{ $summary['count'] }}</dd>
                            </div>
                            <div>
                                <dt>Ukupno trajanje</dt>
                                <dd>{{ $summary['duration_label'] }}</dd>
                            </div>
                            <div class="cart-summary__total">
                                <dt>Ukupna cena</dt>
                                <dd>{{ $summary['price_label'] }}</dd>
                            </div>
                        </dl>

                        <button type="button" class="btn btn--light" disabled>Izaberi termin</button>

                        <a href="{{ route('landing') }}#usluge" class="cart-summary__more">Dodaj još usluga</a>
                    </aside>
                </div>
            @endif
        </div>
    </main>

    @include('partials.site-footer')
@endsection
