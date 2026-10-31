<header class="site-header" id="site-header">
    <div class="site-header__inner">
        <a href="{{ route('landing') }}" class="site-brand" aria-label="Nails By Jeca, početna stranica">
            <span class="site-brand__nails">Nails By</span>
            <span class="site-brand__tag">Jeca</span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Glavna navigacija">
            <a href="{{ route('landing') }}#radovi">Radovi</a>
            <a href="{{ route('landing') }}#usluge">Usluge</a>
            <a href="{{ route('landing') }}#instagram">Instagram</a>
            <a href="{{ route('landing') }}#usluge" class="site-nav__cta">Rezerviši</a>
        </nav>

        <a href="{{ route('landing') }}#usluge" class="site-header__cta">Rezerviši</a>

        <button type="button" class="site-menu-toggle" id="site-menu-toggle"
                aria-controls="site-nav" aria-expanded="false" aria-label="Otvori meni">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>
