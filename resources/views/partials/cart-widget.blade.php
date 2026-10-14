@inject('cartService', 'App\Services\CartService')

{{-- Na stranici korpe se ne prikazuje --}}
@if (!request()->routeIs('cart.index'))
    @php
        $cartCount = $cartService->count();
        $fabClass = 'cart-fab';

        // Ikonica ostaje vidljiva na svakoj stranici dok u korpi ima usluga
        if ($cartCount > 0) {
            $fabClass = 'cart-fab is-visible';
        }
    @endphp

    <div class="cart-widget" id="cart-widget"
         data-store-url="{{ route('cart.store') }}"
         data-state-url="{{ route('cart.state') }}"
         data-error-message="{{ __('messages.cart_generic_error') }}">

        {{-- Pop-up: "Dodali ste ... u korpu" --}}
        <div class="cart-toast" id="cart-toast" aria-hidden="true">
            <div class="cart-toast__icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 4h2.2l2.2 10.4a1 1 0 0 0 1 .8h8.4a1 1 0 0 0 1-.76L19.6 8H6.2"/>
                    <circle cx="9.5" cy="19" r="1.2"/>
                    <circle cx="16.5" cy="19" r="1.2"/>
                </svg>
            </div>

            <div class="cart-toast__body">
                <p class="cart-toast__text">Dodali ste <strong id="cart-toast-name"></strong> u korpu</p>
                <a href="{{ route('cart.index') }}" class="cart-toast__link">
                    Pogledaj celu korpu
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <button type="button" class="cart-toast__close" id="cart-toast-close" aria-label="Zatvori obaveštenje">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        {{-- Ikonica korpe --}}
        <a href="{{ route('cart.index') }}" class="{{ $fabClass }}" id="cart-fab"
           aria-label="Korpa, broj usluga: {{ $cartCount }}">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 4h2.2l2.2 10.4a1 1 0 0 0 1 .8h8.4a1 1 0 0 0 1-.76L19.6 8H6.2"/>
                <circle cx="9.5" cy="19" r="1.2"/>
                <circle cx="16.5" cy="19" r="1.2"/>
            </svg>
            <span class="cart-fab__count" id="cart-fab-count">{{ $cartCount }}</span>
        </a>

        {{-- Za čitače ekrana --}}
        <span class="visually-hidden" id="cart-announcer" role="status" aria-live="polite"></span>
    </div>
@endif
