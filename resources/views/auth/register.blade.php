@extends('auth.layout')

@section('title', 'Daftar akun | Sistem Aset ULBI')
@section('heading', 'Daftar akun mahasiswa')

@section('form')
    <form class="auth-form" data-auth-form="register" method="post" action="{{ route('register.store') }}" novalidate>
        @csrf
        <div class="auth-field-pair">
            <div>
                <label class="form-label" for="npm">NPM</label>
                <input class="form-control @error('npm') is-invalid @enderror" id="npm" name="npm" type="text"
                    value="{{ old('npm') }}" autocomplete="username" inputmode="numeric" pattern="\d{9}"
                    minlength="9" maxlength="9" placeholder="613239001" required
                    aria-describedby="npm-error" aria-invalid="@error('npm') true @else false @enderror">
                <span class="auth-error" id="npm-error" data-error-for="npm">@error('npm') {{ $message }} @enderror</span>
            </div>
            <div>
                <label class="form-label" for="program_studi">Program studi</label>
                <select class="form-select @error('program_studi') is-invalid @enderror" id="program_studi"
                    name="program_studi" required aria-describedby="program_studi-error"
                    aria-invalid="@error('program_studi') true @else false @enderror">
                    <option value="">Pilih program studi</option>
                    @foreach ($programStudi as $nama)
                        <option value="{{ $nama }}" @selected(old('program_studi') === $nama)>{{ $nama }}</option>
                    @endforeach
                </select>
                <span class="auth-error" id="program_studi-error" data-error-for="program_studi">@error('program_studi') {{ $message }} @enderror</span>
            </div>
        </div>
        <div>
            <label class="form-label" for="nama_mahasiswa">Nama lengkap</label>
            <input class="form-control @error('nama_mahasiswa') is-invalid @enderror" id="nama_mahasiswa"
                name="nama_mahasiswa" value="{{ old('nama_mahasiswa') }}" autocomplete="name" required
                aria-describedby="nama_mahasiswa-error" aria-invalid="@error('nama_mahasiswa') true @else false @enderror">
            <span class="auth-error" id="nama_mahasiswa-error" data-error-for="nama_mahasiswa">@error('nama_mahasiswa') {{ $message }} @enderror</span>
        </div>
        <div>
            <label class="form-label" for="email">Email aktif</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                value="{{ old('email') }}" autocomplete="email" inputmode="email" required
                aria-describedby="email-help email-error" aria-invalid="@error('email') true @else false @enderror">
            <p class="auth-caption" id="email-help">Dipakai untuk lupa kata sandi dan pemberitahuan peminjaman yang disetujui.</p>
            <span class="auth-error" id="email-error" data-error-for="email">@error('email') {{ $message }} @enderror</span>
        </div>
        <div>
            <label class="form-label" for="password">Kata sandi</label>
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
            <label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label>
            <div class="auth-password">
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                    autocomplete="new-password" minlength="8" required
                    aria-describedby="password_confirmation-error" aria-invalid="false">
                <button type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation"
                    aria-pressed="false">Tampilkan</button>
            </div>
            <span class="auth-error" id="password_confirmation-error" data-error-for="password_confirmation"></span>
        </div>
        <button class="btn btn-primary auth-submit" type="submit" disabled>Daftar akun</button>
    </form>

    <p class="auth-footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
