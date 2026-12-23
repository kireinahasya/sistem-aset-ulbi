@extends('auth.layout')

@section('title', 'Atur ulang kata sandi | Sistem Aset ULBI')
@section('heading', 'Atur ulang kata sandi')

@section('form')
    <p class="auth-description">
        Buat <strong>kata sandi baru</strong> untuk akun Anda. Tautan ini hanya berlaku
        untuk waktu terbatas dan sekali pakai.
    </p>
    <form class="auth-form" data-auth-form="reset" method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ old('token', $token) }}">
        @error('token')
            <p class="auth-error" role="alert">{{ $message }}</p>
        @enderror
        <div>
            <label class="form-label" for="email">Email akun</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                value="{{ old('email', $email) }}" autocomplete="email" inputmode="email" required
                aria-describedby="email-error" aria-invalid="@error('email') true @else false @enderror">
            <span class="auth-error" id="email-error" data-error-for="email">@error('email') {{ $message }} @enderror</span>
        </div>
        <div>
            <label class="form-label" for="password">Kata sandi baru</label>
            <div class="auth-password">
                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                    type="password" autocomplete="new-password" minlength="8" required
                    aria-describedby="password-help password-error" aria-invalid="@error('password') true @else false @enderror">
                <button type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Tampilkan</button>
            </div>
            <p class="auth-caption" id="password-help">Gunakan minimal 8 karakter.</p>
            <span class="auth-error" id="password-error" data-error-for="password">@error('password') {{ $message }} @enderror</span>
        </div>
        <div>
            <label class="form-label" for="password_confirmation">Konfirmasi kata sandi baru</label>
            <div class="auth-password">
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                    autocomplete="new-password" minlength="8" required aria-describedby="password_confirmation-error"
                    aria-invalid="false">
                <button type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation"
                    aria-pressed="false">Tampilkan</button>
            </div>
            <span class="auth-error" id="password_confirmation-error" data-error-for="password_confirmation"></span>
        </div>
        <button class="btn btn-primary auth-submit" type="submit" disabled>Simpan kata sandi baru</button>
    </form>
    <a class="back-link auth-footer" href="{{ route('login') }}">Kembali ke halaman masuk</a>
@endsection
