@extends('auth.layout')

@section('title', 'Lupa kata sandi | Sistem Aset ULBI')
@section('heading', 'Lupa kata sandi')

@section('form')
    @if ($terkirimKe)
        <div class="auth-sent">
            <span class="auth-icon auth-icon-success" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <path d="m5 12.5 4.2 4.2L19 7" />
                </svg>
            </span>
            <h2 class="auth-sent-title">Periksa email Anda</h2>
            <p class="auth-description auth-sent-text">
                @if ($akun)
                    Tautan atur ulang kata sandi telah dikirim ke email terdaftar akun Anda:
                @else
                    Jika email tersebut terdaftar, tautan atur ulang kata sandi telah dikirim ke:
                @endif
            </p>
            <div class="auth-target auth-target-center">
                <span class="auth-target-label">Email tujuan</span>
                <strong class="auth-target-email">{{ $terkirimKe }}</strong>
            </div>
            <p class="auth-caption auth-sent-help">
                Tidak menemukan email? Periksa folder spam atau promosi, lalu
                <a href="{{ $kirimUlangUrl }}">kirim ulang tautan</a>.
            </p>
        </div>
        <a class="back-link auth-footer auth-footer-center" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    @else
        @if (session('status'))
            <p class="auth-status auth-status-warning" role="status">{{ session('status') }}</p>
        @endif

        @if ($akun)
            <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <rect x="3" y="5" width="18" height="14" rx="2" />
                    <path d="m3.5 7 8.5 6 8.5-6" />
                </svg>
            </span>
            <p class="auth-description">
                Kami akan mengirim tautan untuk <strong>membuat kata sandi baru</strong> ke email
                yang terdaftar di akun ini.
            </p>
            <div class="auth-target">
                <span class="auth-target-label">Dikirim ke</span>
                <strong class="auth-target-email">{{ $akun->email }}</strong>
                <span class="auth-target-account">{{ $akun->namaPanggilan() }} &middot; NPM {{ $akun->npm }}</span>
            </div>
            <form class="auth-form" data-auth-form="forgot" method="post" action="{{ route('password.email') }}" novalidate>
                @csrf
                <input type="hidden" name="npm" value="{{ $akun->npm }}">
                <button class="btn btn-primary auth-submit" type="submit" disabled>Kirim tautan ke email</button>
            </form>
            <p class="auth-alt">
                Bukan akun Anda? <a href="{{ route('password.request', ['ganti' => 1]) }}">Pakai email lain</a>
            </p>
        @else
            <p class="auth-description">
                Masukkan <strong>email terdaftar</strong> pada akun Anda. Kami akan mengirim tautan untuk
                membuat kata sandi baru ke email tersebut.
            </p>
            <form class="auth-form" data-auth-form="forgot" method="post" action="{{ route('password.email') }}" novalidate>
                @csrf
                <div>
                    <label class="form-label" for="email">Email terdaftar</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email') }}" autocomplete="email" inputmode="email" required
                        aria-describedby="email-error" aria-invalid="@error('email') true @else false @enderror">
                    <span class="auth-error" id="email-error" data-error-for="email">@error('email') {{ $message }} @enderror</span>
                </div>
                <button class="btn btn-primary auth-submit" type="submit" disabled>Kirim tautan pemulihan</button>
            </form>
        @endif

        <a class="back-link auth-footer" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    @endif
@endsection
