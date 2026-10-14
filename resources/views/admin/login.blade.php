@extends('layouts.admin')

@section('title', 'Prijava - Admin panel')

@section('content')
    <div class="login-page">
        <div class="login-box">
            <h1 class="login-box__title">Admin prijava</h1>
            <p class="login-box__subtitle">Uloguj se da upravljaš rezervacijama</p>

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
                    >
                </div>

                <button type="submit" class="btn-submit">Prijavi se</button>
            </form>
        </div>
    </div>
@endsection
