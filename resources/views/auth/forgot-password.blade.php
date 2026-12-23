@extends('auth.layout')

@section('title', 'Lupa kata sandi | Sistem Aset ULBI')
@section('heading', 'Lupa kata sandi')

@section('form')
    @if (session('status'))
        <p class="auth-status" role="status">{{ session('status') }}</p>
    @endif

    @if ($akun)
        <p class="auth-description">
            Tautan atur ulang kata sandi akan dikirim ke <strong>email yang Anda daftarkan</strong>
            pada akun berikut.
        </p>
        <div class="auth-target">
            <span class="auth-target-label">Email tujuan</span>
            <strong class="auth-target-email">{{ $akun->email }}</strong>
            <span class="auth-target-account">{{ $akun->namaPanggilan() }} &middot; NPM {{ $akun->npm }}</span>
        </div>
        <form class="auth-form" data-auth-form="forgot" method="post" action="{{ route('password.email') }}" novalidate>
            @csrf
            <input type="hidden" name="npm" value="{{ $akun->npm }}">
            <button class="btn btn-primary auth-submit" type="submit" disabled>Kirim tautan ke email</button>
        </form>
        <p class="auth-caption auth-switch">
            Bukan akun Anda? <a href="{{ route('password.request', ['ganti' => 1]) }}">Gunakan email lain</a>
        </p>
    @else
        <p class="auth-description">
            Masukkan <strong>email terdaftar</strong> pada akun Anda. Kami kirimkan
            <strong>tautan pemulihan</strong> untuk membuat kata sandi baru ke email tersebut.
        </p>
        <form class="auth-form" data-auth-form="forgot" method="post" action="{{ route('password.email') }}" novalidate>
            @csrf
            <div>
                <label class="form-label" for="email">Email akun</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                    value="{{ old('email') }}" autocomplete="email" inputmode="email" required
                    aria-describedby="email-error" aria-invalid="@error('email') true @else false @enderror">
                <span class="auth-error" id="email-error" data-error-for="email">@error('email') {{ $message }} @enderror</span>
            </div>
            <button class="btn btn-primary auth-submit" type="submit" disabled>Kirim tautan pemulihan</button>
        </form>
    @endif

    <a class="back-link auth-footer" href="{{ route('login') }}">Kembali ke halaman masuk</a>
@endsection
