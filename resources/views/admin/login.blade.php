@extends('layouts.admin')

@section('title', 'Prijava - Admin panel')

@section('content')
    <div class="login-page">
        <div class="login-box">
            <h1 class="login-box__title">Admin prijava</h1>
            <p class="login-box__subtitle">Nails By Jeca · rezervacije</p>

            <form method="POST" action="{{ route('admin.login.submit') }}">
                @csrf

                <div class="form-group">
                    <label for="username">Korisničko ime</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        class="{{ $errors->has('username') ? 'has-error' : '' }}"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        autofocus
                    >
                    @error('username')
                    <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Lozinka</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="{{ $errors->has('password') ? 'has-error' : '' }}"
                        autocomplete="current-password"
                    >
                </div>

                {{-- Na telefonu admin ne mora da se prijavljuje iznova svaka 2 sata --}}
                <label class="remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Zapamti me na ovom uređaju</span>
                </label>

                <button type="submit" class="btn-submit">Prijavi se</button>
            </form>
        </div>
    </div>
@endsection
