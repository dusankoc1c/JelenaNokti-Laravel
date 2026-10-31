@extends('layouts.client')

@section('title', 'Jelena Beauty - manikir i pedikir')

@section('content')

    @include('partials.site-header')

    <main id="sadrzaj">
        <section class="hero">
            <div class="hero__media">
                <div class="hero__parallax" data-parallax="0.1">
                    @if ($heroImageUrl != null)
                        <img class="hero__image" src="{{ $heroImageUrl }}" alt="Negovani nokti" fetchpriority="high">
                    @else
                        <div class="hero__image placeholder"></div>
                    @endif
                </div>

                <span class="hero__chip">Online zakazivanje</span>
            </div>

            <div class="hero__content">
                <div class="hero__panel">
                    <span class="hero__shape hero__shape--a" aria-hidden="true"></span>
                    <span class="hero__shape hero__shape--b" aria-hidden="true"></span>

                    <p class="hero__eyebrow">Manikir · Pedikir · Dizajn</p>

                    <h1 class="hero__title">
                        <span class="hero__word"><span style="--i: 0">Pružite</span></span>
                        <span class="hero__word"><span style="--i: 1">vašim</span></span>
                        <span class="hero__word"><span style="--i: 2">noktima</span></span>
                        <span class="hero__word"><span style="--i: 3">negu</span></span>
                        <span class="hero__word"><span style="--i: 4">kakvu</span></span>
                        <span class="hero__word"><span style="--i: 5">zaslužuju</span></span>
                    </h1>

                    <p class="hero__text">
                        Manikir i pedikir u mirnom ambijentu, uz pažnju za svaki detalj.
                        Izaberite uslugu i zakažite termin za par minuta.
                    </p>

                    <div class="hero__actions">
                        <a href="#usluge" class="btn btn--light">Pogledaj Usluge</a>
                        <a href="#radovi" class="btn btn--outline-light">Pogledaj Radove</a>
                    </div>

                    <a href="#radovi" class="hero__scroll" aria-label="Skroluj do radova">Skroluj</a>
                </div>
            </div>
        </section>

        <section class="section works" id="radovi">
            <div class="container">
                <h2 class="section-title works__title" data-reveal>Naši radovi</h2>
            </div>

            <ul class="works__track" id="works-track" tabindex="0" role="region" aria-label="Naši radovi" data-reveal-group>
                @for ($index = 0; $index < 8; $index++)
                    @php
                        $delay = $index * 110;

                        if ($index > 4) {
                            $delay = 440;
                        }
                    @endphp

                    <li class="works__item" data-reveal-item style="--reveal-delay: {{ $delay }}ms">
                        <div class="works__frame">
                            @if (isset($workImageUrls[$index]))
                                <img src="{{ $workImageUrls[$index] }}" alt="Rad salona Jelena Beauty"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="placeholder"></div>
                            @endif
                        </div>
                    </li>
                @endfor
            </ul>

            <div class="container">
                <div class="works__meta">
                    <span class="works__counter" id="works-counter" aria-hidden="true">01 / 08</span>
                    <span class="works__progress" aria-hidden="true"><span id="works-progress"></span></span>
                </div>

                <div class="works__controls">
                    <button type="button" class="icon-button" id="works-prev" aria-label="Prethodni rad">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 5l-7 7 7 7"/>
                        </svg>
                    </button>
                    <span class="works__credit">by Jelena</span>
                    <button type="button" class="icon-button" id="works-next" aria-label="Sledeći rad">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </section>

        @php
            $ribbonWords = ['Manikir', 'Pedikir', 'Nega', 'Dizajn', 'Nails By Jeca'];
        @endphp

        <div class="ribbon" aria-hidden="true">
            <div class="ribbon__track">
                @for ($copy = 0; $copy < 2; $copy++)
                    <div class="ribbon__group">
                        @for ($repeat = 0; $repeat < 2; $repeat++)
                            @foreach ($ribbonWords as $ribbonWord)
                                <span>{{ $ribbonWord }}</span><i></i>
                            @endforeach
                        @endfor
                    </div>
                @endfor
            </div>
        </div>

        @php
            $instagramUrl = 'https://www.instagram.com/nailssbyjeca/';
            $instaRows = [[0, 1, 3], [2, 6, 7]];
            $tileNumber = 0;
        @endphp

        <section class="insta-wraper" id="instagram">
            <h2 class="section-title insta-title" data-reveal="mask">Pratite nas na Instagramu</h2>

            <div class="instagram" data-reveal="scale">

                <div class="insta-naslov">
                    <div class="insta-pf">
                        <div class="insta-pf-slika">
                            @if (file_exists(public_path('images/profil.jpg')))
                                <img src="{{ asset('images/profil.jpg') }}" alt="@@nailssbyjeca" loading="lazy">
                            @else
                                <span>NJ</span>
                            @endif
                        </div>
                    </div>

                    <div class="insta-info">
                        <div class="insta-top">
                            <p class="insta-name">@@nailssbyjeca</p>
                        </div>
                        <p class="insta-bio">Manikir, pedikir i dizajn na noktima.</p>
                    </div>

                    <a href="{{ $instagramUrl }}" class="insta-follow" target="_blank" rel="noopener noreferrer">
                        Zaprati
                    </a>
                </div>

                <div class="insta-tab">
                    <span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3h18v18H3z M9 3v18 M15 3v18 M3 9h18 M3 15h18"/>
                        </svg>
                        Objave
                    </span>
                </div>

                <div class="insta-sadrzaj" data-reveal-group>
                    @foreach ($instaRows as $row)
                        <div class="insta-row">
                            @foreach ($row as $imageIndex)
                                <a href="{{ $instagramUrl }}" class="insta-slika" target="_blank" rel="noopener noreferrer"
                                   data-reveal-item style="--reveal-delay: {{ $tileNumber * 110 }}ms">
                                    @if (isset($workImageUrls[$imageIndex]))
                                        <img src="{{ $workImageUrls[$imageIndex] }}"
                                             alt="Rad salona, otvara Instagram" loading="lazy" decoding="async">
                                    @else
                                        <div class="placeholder"></div>
                                    @endif

                                    <span class="insta-overlay" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                             stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                                            <circle cx="12" cy="12" r="4"/>
                                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                        </svg>
                                    </span>
                                </a>

                                @php $tileNumber++; @endphp
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section services" id="usluge">
            <div class="container">

                <div class="services__intro" data-reveal-group>
                    <h2 class="section-title services__title" data-reveal="mask">Usluge koje pružamo</h2>

                    <span class="services__bar" aria-hidden="true" data-reveal-item
                          style="--reveal-delay: 200ms"></span>

                    <p class="services__lead" data-reveal-item style="--reveal-delay: 300ms">
                        Pogledajte šta nudimo i izaberite uslugu koja vam odgovara.
                        Termin zakazujete direktno ovde, bez poziva i čekanja.
                    </p>

                    <ul class="services__points">
                        <li data-reveal-item style="--reveal-delay: 450ms">Više usluga u jednom dolasku</li>
                        <li data-reveal-item style="--reveal-delay: 570ms">Potvrda termina na mejl</li>
                    </ul>
                </div>

                @if (count($groups) == 0)
                    <p class="services__empty">Usluge će uskoro biti dostupne.</p>
                @endif

                @php $serviceCounter = 0; @endphp

                @foreach ($groups as $group)
                    @php
                        if ($group['depth'] == 0) {
                            $headingClass = 'services__category';
                        } else {
                            $headingClass = 'services__category services__category--sub';
                        }
                    @endphp

                    <h3 class="{{ $headingClass }}" data-reveal>{{ $group['category']->name }}</h3>

                    @foreach ($group['services'] as $service)
                        @php
                            if ($serviceCounter % 2 == 0) {
                                $side = 'left';
                            } else {
                                $side = 'right';
                            }
                            $serviceCounter++;

                            $groupCount = count($service->optionGroups);
                            $hasOptions = '0';
                            $isAutoAdd = '0';

                            if ($groupCount > 0) {
                                $hasOptions = '1';
                            }

                            if ($groupCount == 1 && $service->optionGroups->first()->is_required) {
                                $isAutoAdd = '1';
                            }
                        @endphp

                        <article class="service-row service-row--image-{{ $side }}" data-reveal-group>
                            <div class="service-row__media" data-reveal-item>
                                <div class="service-row__shape"></div>
                                <div class="service-row__frame">
                                    @if ($service->image_url != null)
                                        <img src="{{ $service->image_url }}" alt="{{ $service->name }}"
                                             loading="lazy" decoding="async" data-parallax="0.07">
                                    @else
                                        <div class="placeholder"></div>
                                    @endif
                                </div>
                            </div>

                            <div class="service-row__card" data-reveal-item>
                                <h4 class="service-row__name">{{ $service->name }}</h4>

                                @if ($service->description != null)
                                    <p class="service-row__description">{{ $service->description }}</p>
                                @endif

                                <div class="service-row__facts">
                                    <span class="service-row__price">{{ $service->price_label }}</span>
                                    <span>{{ $service->duration_label }}</span>
                                </div>

                                @if ($hasOptions == '1')
                                    <button type="button" class="btn btn--light btn--with-icon" data-reserve
                                            data-service-id="{{ $service->id }}" data-has-options="1"
                                            aria-expanded="false" aria-controls="option-panel-{{ $service->id }}">
                                        Rezerviši
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>
                                    </button>
                                @else
                                    <button type="button" class="btn btn--light" data-reserve
                                            data-service-id="{{ $service->id }}" data-has-options="0">
                                        Rezerviši
                                    </button>
                                @endif

                                @if ($hasOptions == '1')
                                    <div class="option-panel" id="option-panel-{{ $service->id }}"
                                         data-service-id="{{ $service->id }}" data-auto-add="{{ $isAutoAdd }}">
                                        <div class="option-panel__inner">
                                            <div class="option-panel__content">

                                                @foreach ($service->optionGroups as $optionGroup)
                                                    @php
                                                        $groupRequired = '0';

                                                        if ($optionGroup->is_required) {
                                                            $groupRequired = '1';
                                                        }
                                                    @endphp

                                                    <fieldset class="pick-group" data-required="{{ $groupRequired }}"
                                                              data-missing-message="{{ __('messages.cart_option_required', ['group' => $optionGroup->name]) }}">
                                                        <legend class="pick-group__title">{{ $optionGroup->name }}</legend>

                                                        <div class="pick-group__list">
                                                            @if (!$optionGroup->is_required)
                                                                <label class="option-choice">
                                                                    <input class="option-choice__input" type="radio"
                                                                           name="service-{{ $service->id }}-group-{{ $optionGroup->id }}"
                                                                           value="" checked>
                                                                    <span class="option-choice__box">
                                                                        <span class="option-choice__name">Bez izbora</span>
                                                                    </span>
                                                                </label>
                                                            @endif

                                                            @foreach ($optionGroup->options as $option)
                                                                @php
                                                                    $priceDeltaText = '';
                                                                    $durationDeltaText = '';
                                                                    $priceDelta = (float) $option->price_delta;
                                                                    $durationDelta = (int) $option->duration_delta;

                                                                    if ($service->price !== null && $priceDelta > 0) {
                                                                        $priceDeltaText = '+' . number_format($priceDelta, 0, ',', '.') . ' RSD';
                                                                    }

                                                                    if ($service->price !== null && $priceDelta < 0) {
                                                                        $priceDeltaText = '-' . number_format(abs($priceDelta), 0, ',', '.') . ' RSD';
                                                                    }

                                                                    if ($durationDelta > 0) {
                                                                        $durationDeltaText = '+' . $durationDelta . ' min';
                                                                    }

                                                                    if ($durationDelta < 0) {
                                                                        $durationDeltaText = '-' . abs($durationDelta) . ' min';
                                                                    }
                                                                @endphp

                                                                <label class="option-choice">
                                                                    <input class="option-choice__input" type="radio"
                                                                           name="service-{{ $service->id }}-group-{{ $optionGroup->id }}"
                                                                           value="{{ $option->id }}">
                                                                    <span class="option-choice__box">
                                                                        <span class="option-choice__name">{{ $option->name }}</span>
                                                                        <span class="option-choice__meta">
                                                                            @if ($priceDeltaText != '')
                                                                                <span>{{ $priceDeltaText }}</span>
                                                                            @endif
                                                                            @if ($durationDeltaText != '')
                                                                                <span>{{ $durationDeltaText }}</span>
                                                                            @endif
                                                                        </span>
                                                                    </span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </fieldset>
                                                @endforeach

                                                <p class="option-panel__error" role="alert"></p>

                                                @if ($isAutoAdd != '1')
                                                    <button type="button" class="btn btn--light option-panel__confirm"
                                                            data-option-confirm>
                                                        Dodaj u korpu
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                @endforeach
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
