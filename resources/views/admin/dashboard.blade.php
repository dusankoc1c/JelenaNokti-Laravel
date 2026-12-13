@extends('layouts.admin-panel')

@section('title', 'Rezervacije - Admin')

@section('content')
    <div class="dash" id="dash"
         data-approve-url="{{ route('admin.reservations.approve', ['reservation' => '__ID__']) }}"
         data-reject-url="{{ route('admin.reservations.reject', ['reservation' => '__ID__']) }}"
         data-cancel-url="{{ route('admin.reservations.cancel', ['reservation' => '__ID__']) }}"
         data-csrf="{{ csrf_token() }}"
         data-error="{{ __('messages.calendar_generic_error') }}">

        <div class="dash-head">
            <h1 class="page-header__title">Rezervacije</h1>
            <p class="dash-head__date">{{ $todayLabel }}</p>
        </div>

        <div class="dash-stats">
            <a href="#zahtevi" class="dash-stat dash-stat--pending {{ $counts['pending'] > 0 ? 'has-items' : '' }}" data-stat="pending">
                <span class="dash-stat__value" data-count="pending">{{ $counts['pending'] }}</span>
                <span class="dash-stat__label">Čeka potvrdu</span>
            </a>
            <a href="#danas" class="dash-stat">
                <span class="dash-stat__value" data-count="today">{{ $counts['today'] }}</span>
                <span class="dash-stat__label">Danas</span>
            </a>
            <a href="#agenda" class="dash-stat">
                <span class="dash-stat__value" data-count="tomorrow">{{ $counts['tomorrow'] }}</span>
                <span class="dash-stat__label">Sutra</span>
            </a>
        </div>

        <div class="dash-notice" id="dash-notice" hidden>
            <span>Stigli su novi zahtevi.</span>
            <button type="button" class="dash-notice__btn" data-action="reload">Prikaži</button>
        </div>

        <div class="dash-columns">

            {{-- ===== Zahtevi koji cekaju potvrdu ===== --}}
            <section class="dash-section" id="zahtevi" aria-labelledby="pending-title">
                <h2 class="dash-section__title" id="pending-title">
                    Čeka potvrdu
                    <span class="dash-count" data-count="pending" @if ($counts['pending'] === 0) data-zero @endif>{{ $counts['pending'] }}</span>
                </h2>

                <div class="dash-empty" id="pending-empty" @if ($counts['pending'] > 0) hidden @endif>
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                    </svg>
                    <span>Sve je obrađeno. Novi zahtevi će se pojaviti ovde.</span>
                </div>

                <ul class="req-list" id="pending-list">
                    @foreach ($pending as $request)
                        <li class="req {{ $request['is_past'] ? 'is-past' : '' }}" data-item data-id="{{ $request['id'] }}">
                            <div class="req__top">
                                <div class="req__when">
                                    <span class="req__day">{{ $request['day_label'] }}</span>
                                    <span class="req__date">{{ $request['date_label'] }}</span>
                                    <span class="req__time">{{ $request['start_time'] }} – {{ $request['end_time'] }}</span>
                                </div>
                                @if ($request['is_past'])
                                    <span class="req__past">Termin je prošao</span>
                                @endif
                            </div>

                            <h3 class="req__name">{{ $request['name'] }}</h3>

                            @if (count($request['items']) > 0)
                                <ul class="req__items">
                                    @foreach ($request['items'] as $item)
                                        <li>
                                            {{ $item['name'] }}
                                            @if ($item['options'] !== null)
                                                <small>· {{ $item['options'] }}</small>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <p class="req__meta">
                                <span>{{ $request['duration_label'] }}</span>
                                @if ($request['price_label'] !== null)
                                    <strong class="{{ $request['needs_price'] ? 'req__ask' : '' }}">{{ $request['price_label'] }}</strong>
                                @endif
                            </p>

                            @if ($request['note'])
                                <p class="req__note">„{{ $request['note'] }}"</p>
                            @endif

                            <div class="req__contact">
                                @if ($request['contact_text'] !== '')
                                    <span class="req__contact-text">{{ $request['contact_text'] }}</span>
                                @endif

                                @if (count($request['contact_links']) > 0)
                                    <div class="contact-links">
                                        @foreach ($request['contact_links'] as $link)
                                            <a href="{{ $link['url'] }}" class="contact-link contact-link--{{ $link['kind'] }}"
                                               @if (str_starts_with($link['url'], 'https://')) target="_blank" rel="noopener noreferrer" @endif>
                                                {{ $link['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($request['email'])
                                    <a href="mailto:{{ $request['email'] }}" class="req__email">{{ $request['email'] }}</a>
                                @endif
                            </div>

                            <p class="req__foot">
                                <span>{{ $request['received_label'] }}</span>
                                <a href="{{ $request['calendar_url'] }}">Vidi u kalendaru</a>
                            </p>

                            <div data-panel="main">
                                @if ($request['needs_price'] && !$request['is_past'])
                                    <div class="req__price">
                                        <label for="price-{{ $request['id'] }}">Konačna cena (nije obavezna)</label>
                                        <div class="req__price-row">
                                            <input type="text" id="price-{{ $request['id'] }}" data-price
                                                   inputmode="numeric" autocomplete="off" maxlength="12" placeholder="npr. 2500">
                                            <span>RSD</span>
                                        </div>
                                        <p class="req__hint">Neka usluga nema cenu. Ako ostaviš prazno, ostaje „Na upit".</p>
                                    </div>
                                @endif

                                <div class="req__actions {{ $request['is_past'] ? 'req__actions--single' : '' }}">
                                    @if (!$request['is_past'])
                                        <button type="button" class="btn btn--approve" data-action="approve">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                                            Potvrdi
                                        </button>
                                        <button type="button" class="btn btn--ghost" data-action="reject-start">Odbij</button>
                                    @else
                                        <button type="button" class="btn btn--ghost" data-action="reject-start">Ukloni zahtev</button>
                                    @endif
                                </div>
                            </div>

                            <div class="req__confirm" data-panel="reject" hidden>
                                @if ($request['can_notify'])
                                    <label class="msg-label" for="reject-reason-{{ $request['id'] }}">Poruka klijentu (nije obavezna)</label>
                                    <textarea class="msg-input" id="reject-reason-{{ $request['id'] }}" rows="2" maxlength="500" data-reason
                                              placeholder="npr. Taj dan je popunjen, slobodno je u petak posle 16h."></textarea>
                                    <label class="notify-check">
                                        <input type="checkbox" data-notify checked>
                                        <span>Pošalji klijentu mejl da termin nije potvrđen</span>
                                    </label>
                                    <p class="req__hint">Termin postaje ponovo slobodan.</p>
                                @else
                                    <p>Zahtev će biti uklonjen. Termin je već prošao, pa klijent ne dobija mejl.</p>
                                @endif
                                <div class="req__actions req__actions--even">
                                    <button type="button" class="btn btn--danger-solid" data-action="reject">{{ $request['is_past'] ? 'Da, ukloni' : 'Da, odbij' }}</button>
                                    <button type="button" class="btn btn--ghost" data-action="back">Nazad</button>
                                </div>
                            </div>

                            <div class="req__stale" data-panel="stale" hidden>
                                <button type="button" class="btn btn--ghost" data-action="reload">Osveži stranicu</button>
                            </div>

                            <p class="req__error" data-error role="alert"></p>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- ===== Svi naredni potvrdjeni termini, po 5 (dugme "Pogledaj jos" otvara sledece) ===== --}}
            <section class="dash-section" id="agenda" aria-labelledby="agenda-title">
                <h2 class="dash-section__title" id="agenda-title">Potvrđeni termini</h2>

                <div class="agenda" id="agenda-days" data-page-size="{{ $agendaPageSize }}">
                    @foreach ($days as $day)
                        @if ($day['is_today'] || count($day['reservations']) > 0)
                            <div class="agenda-day {{ $day['is_today'] ? 'is-today' : '' }}" data-agenda-day
                                 @if ($day['is_today']) id="danas" @endif @if ($day['hidden']) hidden @endif>
                                <h3 class="agenda-day__title">{{ $day['label'] }}</h3>

                                @if (count($day['reservations']) === 0)
                                    <p class="agenda-empty">Nema potvrđenih termina.</p>
                                @else
                                    <ul class="agenda-list">
                                        @foreach ($day['reservations'] as $appointment)
                                            <li class="appt {{ $appointment['is_past'] ? 'is-past' : '' }}" data-item data-agenda-item data-id="{{ $appointment['id'] }}"
                                                @if ($appointment['position'] >= $agendaPageSize) hidden @endif>
                                                <details>
                                                    <summary class="appt__summary">
                                                        <span class="appt__time">
                                                            {{ $appointment['start_time'] }}
                                                            <small>{{ $appointment['end_time'] }}</small>
                                                        </span>
                                                        <span class="appt__main">
                                                            <span class="appt__name">{{ $appointment['name'] }}</span>
                                                            <span class="appt__services">
                                                                {{ implode(', ', array_column($appointment['items'], 'name')) ?: 'Termin' }}
                                                            </span>
                                                        </span>
                                                        <svg class="appt__chevron" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                                             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                             aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                                    </summary>

                                                    <div class="appt__body">
                                                        <dl class="appt__rows">
                                                            @if (count($appointment['items']) > 0)
                                                                <div>
                                                                    <dt>Usluge</dt>
                                                                    <dd>
                                                                        @foreach ($appointment['items'] as $item)
                                                                            <span class="appt__item">
                                                                                {{ $item['name'] }}
                                                                                @if ($item['options'] !== null)
                                                                                    <small>({{ $item['options'] }})</small>
                                                                                @endif
                                                                            </span>
                                                                        @endforeach
                                                                    </dd>
                                                                </div>
                                                            @endif
                                                            <div><dt>Trajanje</dt><dd>{{ $appointment['duration_label'] }}</dd></div>
                                                            @if ($appointment['price_label'] !== null)
                                                                <div><dt>Cena</dt><dd>{{ $appointment['price_label'] }}</dd></div>
                                                            @endif
                                                            @if ($appointment['contact_text'] !== '')
                                                                <div><dt>Kontakt</dt><dd>{{ $appointment['contact_text'] }}</dd></div>
                                                            @endif
                                                            @if ($appointment['note'])
                                                                <div><dt>Napomena</dt><dd class="appt__note">{{ $appointment['note'] }}</dd></div>
                                                            @endif
                                                        </dl>

                                                        @if (count($appointment['contact_links']) > 0)
                                                            <div class="contact-links">
                                                                @foreach ($appointment['contact_links'] as $link)
                                                                    <a href="{{ $link['url'] }}" class="contact-link contact-link--{{ $link['kind'] }}"
                                                                       @if (str_starts_with($link['url'], 'https://')) target="_blank" rel="noopener noreferrer" @endif>
                                                                        {{ $link['label'] }}
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif

                                                        <p class="req__foot">
                                                            <span>{{ $appointment['received_label'] }}</span>
                                                            <a href="{{ $appointment['calendar_url'] }}">Vidi u kalendaru</a>
                                                        </p>

                                                        @if (!$appointment['is_past'])
                                                            <div data-panel="main">
                                                                <button type="button" class="btn btn--danger appt__cancel-btn" data-action="cancel-start">Otkaži termin</button>
                                                            </div>

                                                            <div class="appt__cancel" data-panel="cancel" hidden>
                                                                @if ($appointment['can_notify'])
                                                                    <label class="msg-label" for="cancel-reason-{{ $appointment['id'] }}">Poruka klijentu (nije obavezna)</label>
                                                                    <textarea class="msg-input" id="cancel-reason-{{ $appointment['id'] }}" rows="2" maxlength="500" data-reason
                                                                              placeholder="npr. Razbolela sam se, javiću se za novi termin."></textarea>
                                                                    <label class="notify-check">
                                                                        <input type="checkbox" data-notify checked>
                                                                        <span>Pošalji klijentu mejl o otkazivanju</span>
                                                                    </label>
                                                                    <p class="req__hint">Termin postaje slobodan.</p>
                                                                @else
                                                                    <label class="msg-label" for="cancel-reason-{{ $appointment['id'] }}">Razlog otkazivanja (samo za tebe, nije obavezan)</label>
                                                                    <textarea class="msg-input" id="cancel-reason-{{ $appointment['id'] }}" rows="2" maxlength="500" data-reason></textarea>
                                                                    <p class="req__hint">Termin postaje slobodan. Klijent nema email, pa mu se javi sama.</p>
                                                                @endif
                                                                <div class="req__actions req__actions--even">
                                                                    <button type="button" class="btn btn--danger-solid" data-action="cancel">Potvrdi otkazivanje</button>
                                                                    <button type="button" class="btn btn--ghost" data-action="back">Nazad</button>
                                                                </div>
                                                            </div>
                                                        @endif

                                                        <p class="req__error" data-error role="alert"></p>
                                                    </div>
                                                </details>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif
                    @endforeach

                    @if ($agendaTotal > $agendaPageSize)
                        <button type="button" class="btn btn--ghost agenda-load" data-action="agenda-more">
                            Pogledaj još <span class="agenda-load__left" data-agenda-left>({{ $agendaTotal - $agendaPageSize }})</span>
                        </button>
                    @endif

                    <a href="{{ route('admin.calendar') }}" class="agenda-more">Ceo kalendar →</a>
                </div>
            </section>
        </div>

        <div class="dash-toast" id="dash-toast" role="status" aria-live="polite" hidden></div>
    </div>

    <script src="{{ asset('js/admin-dashboard.js') }}?v={{ filemtime(public_path('js/admin-dashboard.js')) }}"></script>
@endsection
