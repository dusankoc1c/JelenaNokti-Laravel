@extends('layouts.admin-panel')

@section('title', 'Kontrolna tabla - Admin')

@section('content')
    <div class="page-header">
        <h1 class="page-header__title">Kontrolna tabla</h1>
        <p class="page-header__subtitle">Pregled rezervacija salona</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card__value">{{ $ukupnoRezervacija }}</div>
            <div class="stat-card__label">Ukupno rezervacija</div>
        </div>

        <div class="stat-card stat-card--pending">
            <div class="stat-card__value">{{ $naCekanju }}</div>
            <div class="stat-card__label">Na čekanju</div>
        </div>

        <div class="stat-card">
            <div class="stat-card__value">{{ $danas }}</div>
            <div class="stat-card__label">Danas</div>
        </div>
    </div>

    <div class="section-box">
        <div class="section-box__title">Rezervacije na čekanju</div>
        <div class="empty-state">
            Trenutno nema rezervacija za pregled.
        </div>
    </div>
@endsection
