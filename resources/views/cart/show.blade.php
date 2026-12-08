@extends('layouts.client')

@section('title', 'Korpa - Nails By Jeca')

@section('content')

    @include('partials.site-header')

    <main class="cart-page" id="sadrzaj">
        <div class="container">
            <h1 class="section-title cart-page__title">Vaša korpa</h1>

            @if (session('success'))
                <div class="cart-alert" role="status">{{ session('success') }}</div>
            @endif

            @if (count($lines) == 0)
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

                    <div class="cart-main">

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

                        <section class="booking" id="booking"
                                 data-slots-url="{{ route('cart.slots') }}"
                                 data-from="{{ $bookableRange['from'] }}"
                                 data-to="{{ $bookableRange['to'] }}"
                                 data-error="{{ __('messages.booking_load_error') }}">

                            <h2 class="booking__title">Izaberite termin</h2>
                            <p class="booking__hint">
                                Vaše usluge traju {{ $summary['duration_label'] }}. Prikazani su samo termini u kojima stane cela usluga.
                            </p>

                            <div class="booking__month">
                                <button type="button" class="booking__nav" id="booking-prev" aria-label="Prethodni mesec">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 5l-7 7 7 7"/>
                                    </svg>
                                </button>

                                <h3 class="booking__month-label" id="booking-month-label" aria-live="polite"></h3>

                                <button type="button" class="booking__nav" id="booking-next" aria-label="Sledeći mesec">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="booking__weekdays" aria-hidden="true">
                                <span>Pon</span><span>Uto</span><span>Sre</span><span>Čet</span>
                                <span>Pet</span><span>Sub</span><span>Ned</span>
                            </div>

                            <div class="booking__grid" id="booking-grid"></div>

                            <p class="booking__status" id="booking-status" role="status"></p>

                            <div class="booking__times" id="booking-times" hidden>
                                <h3 class="booking__times-title" id="booking-times-title"></h3>
                                <div id="booking-times-groups"></div>
                            </div>
                        </section>

                        <section class="booking" id="booking-form-box">
                            <h2 class="booking__title">Vaši podaci</h2>
                            <p class="booking__hint">
                                Potvrda termina stiže na email koji upišete. Ako salon ima pitanja, javiće vam se putem kanala koji izaberete.
                            </p>

                            @php
                                $contactChannels = [
                                    'whatsapp' => 'WhatsApp',
                                    'viber' => 'Viber',
                                    'sms' => 'SMS',
                                    'instagram' => 'Instagram',
                                ];
                            @endphp

                            <form id="booking-form" class="booking-form" novalidate
                                  data-store-url="{{ route('booking.store') }}"
                                  data-too-many="{{ __('messages.booking_too_many_requests') }}"
                                  data-expired="{{ __('messages.booking_session_expired') }}"
                                  data-generic="{{ __('messages.booking_generic_error') }}">

                                <div class="field">
                                    <label for="booking-name">Ime i prezime</label>
                                    <input type="text" id="booking-name" name="name" autocomplete="name"
                                           maxlength="100" aria-required="true">
                                    <p class="field__error" data-error-for="name"></p>
                                </div>

                                <fieldset class="field field--channels">
                                    <legend>Kako želite da vas kontaktiramo?</legend>

                                    <div class="channel-options">
                                        @foreach ($contactChannels as $channelValue => $channelName)
                                            <label class="channel">
                                                <input type="radio" class="channel__input" name="contact_method"
                                                       value="{{ $channelValue }}">
                                                <span class="channel__box">{{ $channelName }}</span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <p class="field__error" data-error-for="contact_method"></p>
                                </fieldset>

                                <div class="field" id="contact-value-field" hidden>
                                    <label for="booking-contact-value" id="contact-value-label">Broj telefona</label>
                                    <input type="tel" id="booking-contact-value" name="contact_value" maxlength="100"
                                           autocomplete="tel" aria-required="true">
                                    <p class="field__hint" id="contact-value-hint"></p>
                                    <p class="field__error" data-error-for="contact_value"></p>
                                </div>

                                <div class="field">
                                    <label for="booking-email">Email</label>
                                    <input type="email" id="booking-email" name="email" autocomplete="email"
                                           inputmode="email" maxlength="150" aria-required="true">
                                    <p class="field__hint">Na ovaj email šaljemo potvrdu termina.</p>
                                    <p class="field__error" data-error-for="email"></p>
                                </div>

                                <div class="field">
                                    <label for="booking-note">Napomena (nije obavezna)</label>
                                    <textarea id="booking-note" name="note" rows="3" maxlength="500"></textarea>
                                    <p class="field__error" data-error-for="note"></p>
                                </div>

                                <div class="field field--consent">
                                    <label for="booking-consent">
                                        <input type="checkbox" id="booking-consent" name="consent" value="1">
                                        <span>Slažem se da salon koristi moje podatke samo radi zakazivanja i potvrde termina
                                            (<a href="{{ route('privacy') }}" target="_blank" rel="noopener">politika privatnosti</a>).</span>
                                    </label>
                                    <p class="field__error" data-error-for="consent"></p>
                                </div>

                                <div class="hp" aria-hidden="true">
                                    <label>Ne popunjavajte ovo polje
                                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                                    </label>
                                </div>

                                @if ($turnstileSiteKey !== null)
                                    <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
                                @endif

                                <p class="booking-form__error" id="booking-form-error" role="alert"></p>
                            </form>
                        </section>
                    </div>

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
                            <div>
                                <dt>Termin</dt>
                                <dd id="summary-slot">Nije izabran</dd>
                            </div>
                            <div class="cart-summary__total">
                                <dt>Ukupna cena</dt>
                                <dd>{{ $summary['price_label'] }}</dd>
                            </div>
                        </dl>

                        <button type="submit" form="booking-form" class="btn btn--light" id="booking-submit" disabled>
                            Pošalji zahtev
                        </button>
                        <p class="cart-summary__note" id="booking-submit-hint">Izaberite termin da biste poslali zahtev.</p>

                        <a href="{{ route('landing') }}#usluge" class="cart-summary__more">Dodaj još usluga</a>
                    </aside>
                </div>
            @endif
        </div>
    </main>

    @include('partials.site-footer')

    @if ($turnstileSiteKey !== null && count($lines) > 0)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

    <script src="{{ asset('js/booking.js') }}?v={{ filemtime(public_path('js/booking.js')) }}"></script>
@endsection
