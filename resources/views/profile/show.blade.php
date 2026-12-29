@extends('layouts.app')

@section('title', 'Profil mahasiswa | Sistem Aset ULBI')

@section('content')
    <div class="container-xl availability-page">
        <header class="availability-heading availability-page-heading">
            <h1>Profil mahasiswa</h1>
            <a class="back-link" href="{{ route('borrowings.index') }}">Pengajuan saya</a>
        </header>
        <p class="catalog-intro">
            Informasi akun mengikuti data akademik. Perbarui kata sandi secara berkala untuk menjaga keamanan akun.
        </p>

        <div class="profile-layout">
            <section class="availability-panel" aria-labelledby="judul-data-akun">
                <h2 class="panel-heading" id="judul-data-akun">Data akun</h2>
                <dl class="profile-list">
                    <div class="profile-row">
                        <dt>Nama lengkap</dt>
                        <dd>{{ $mahasiswa->nama_mahasiswa }}</dd>
                    </div>
                    <div class="profile-row">
                        <dt>NPM</dt>
                        <dd>{{ $mahasiswa->npm }}</dd>
                    </div>
                    <div class="profile-row">
                        <dt>Program studi</dt>
                        <dd>{{ $mahasiswa->program_studi }}</dd>
                    </div>
                    <div class="profile-row">
                        <dt>Angkatan</dt>
                        <dd>{{ $mahasiswa->angkatan ?? '-' }}</dd>
                    </div>
                    <div class="profile-row">
                        <dt>Email terdaftar</dt>
                        <dd>{{ $mahasiswa->email }}</dd>
                    </div>
                    <div class="profile-row">
                        <dt>Status mahasiswa</dt>
                        <dd>{{ $mahasiswa->status_mahasiswa ? ucfirst($mahasiswa->status_mahasiswa) : '-' }}</dd>
                    </div>
                </dl>
                <p class="profile-note">
                    Nama, NPM, dan program studi mengikuti data mahasiswa. Email terdaftar dipakai untuk tautan atur
                    ulang kata sandi dan pemberitahuan peminjaman yang disetujui.
                </p>
            </section>

            <section class="availability-panel" aria-labelledby="judul-ganti-kata-sandi">
                <h2 class="panel-heading" id="judul-ganti-kata-sandi">Ganti kata sandi</h2>
                <div class="profile-body">
                    @if (session('status'))
                        <p class="auth-status" role="status">{{ session('status') }}</p>
                    @endif
                    <p class="profile-description">
                        Masukkan kata sandi saat ini, lalu buat kata sandi baru minimal 8 karakter.
                    </p>
                    <form class="auth-form" data-auth-form="profile-password" method="post"
                        action="{{ route('profile.password.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="form-label" for="current_password">Kata sandi saat ini</label>
                            <div class="auth-password">
                                <input class="form-control @error('current_password') is-invalid @enderror"
                                    id="current_password" name="current_password" type="password"
                                    autocomplete="current-password" required
                                    aria-describedby="current_password-error"
                                    aria-invalid="@error('current_password') true @else false @enderror">
                                <button type="button" data-toggle-password="current_password"
                                    aria-controls="current_password" aria-pressed="false">Tampilkan</button>
                            </div>
                            <span class="auth-error" id="current_password-error"
                                data-error-for="current_password">@error('current_password') {{ $message }} @enderror</span>
                        </div>
                        <div>
                            <label class="form-label" for="password">Kata sandi baru</label>
                            <div class="auth-password">
                                <input class="form-control @error('password') is-invalid @enderror" id="password"
                                    name="password" type="password" autocomplete="new-password" minlength="8" required
                                    aria-describedby="password-help password-error"
                                    aria-invalid="@error('password') true @else false @enderror">
                                <button type="button" data-toggle-password="password" aria-controls="password"
                                    aria-pressed="false">Tampilkan</button>
                            </div>
                            <p class="auth-caption" id="password-help">
                                Gunakan minimal 8 karakter dan berbeda dari kata sandi saat ini.
                            </p>
                            <span class="auth-error" id="password-error"
                                data-error-for="password">@error('password') {{ $message }} @enderror</span>
                        </div>
                        <div>
                            <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                            <div class="auth-password">
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                    type="password" autocomplete="new-password" minlength="8" required
                                    aria-describedby="password_confirmation-error" aria-invalid="false">
                                <button type="button" data-toggle-password="password_confirmation"
                                    aria-controls="password_confirmation" aria-pressed="false">Tampilkan</button>
                            </div>
                            <span class="auth-error" id="password_confirmation-error"
                                data-error-for="password_confirmation">@error('password_confirmation') {{ $message }} @enderror</span>
                        </div>
                        <button class="btn btn-primary auth-submit" type="submit">Simpan kata sandi baru</button>
                    </form>
                    <p class="profile-alt">
                        Lupa kata sandi saat ini? <a href="{{ route('password.request') }}">Atur ulang lewat email</a>
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/ulbi/auth.js') }}" defer></script>
@endpush
