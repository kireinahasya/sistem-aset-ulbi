@extends('auth.layout')

@section('title', 'Masuk | Sistem Aset ULBI')
@section('heading', 'Masuk ke akun')

@section('form')
    @if (session('status'))
        <p class="auth-status" role="status">{{ session('status') }}</p>
    @endif
    <form class="auth-form" data-auth-form="login" method="post" action="{{ route('login.store') }}" novalidate>
        @csrf
        <div>
            <label class="form-label" for="npm">NPM</label>
            <input class="form-control @error('npm') is-invalid @enderror" id="npm" name="npm" type="text"
                value="{{ old('npm', $npmTerakhir) }}" autocomplete="username" inputmode="numeric" pattern="\d{9}"
                minlength="9" maxlength="9" placeholder="613239001" required
                aria-describedby="npm-error" aria-invalid="@error('npm') true @else false @enderror">
            <span class="auth-error" id="npm-error" data-error-for="npm">@error('npm') {{ $message }} @enderror</span>
        </div>
        <div>
            <label class="form-label" for="password">Kata sandi</label>
            <div class="auth-password">
                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                    type="password" autocomplete="current-password" required
                    aria-describedby="password-error" aria-invalid="@error('password') true @else false @enderror">
                <button type="button" data-toggle-password="password" aria-controls="password"
                    aria-pressed="false">Tampilkan</button>
            </div>
            <span class="auth-error" id="password-error" data-error-for="password">@error('password') {{ $message }} @enderror</span>
        </div>
        <div class="auth-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1"
                @checked(old('remember'))>
            <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
        </div>
        <a class="back-link auth-forgot" href="{{ route('password.request') }}">Lupa kata sandi?</a>
        <button class="btn btn-primary auth-submit" type="submit" disabled>Masuk</button>
    </form>

    <p class="auth-footer">Belum punya akun mahasiswa? <a href="{{ route('register') }}">Daftar akun</a></p>
@endsection
