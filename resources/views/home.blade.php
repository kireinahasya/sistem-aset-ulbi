@extends('layouts.app')

@section('title', 'Beranda | Sistem Aset ULBI')

@php($homeDescription = 'Cek ketersediaan ruangan dan sarana kampus ULBI, cari ruang sesuai kapasitas dan fasilitas, lalu ajukan peminjaman secara daring.')

@push('head')
    <link rel="preload" as="image" href="{{ asset('assets/ulbi/gedung-ulbi.webp') }}" fetchpriority="high">
    <meta name="description" content="{{ $homeDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Sistem Aset ULBI">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Beranda | Sistem Aset ULBI">
    <meta property="og:description" content="{{ $homeDescription }}">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('assets/ulbi/gedung-ulbi.webp') }}">
    <meta property="og:image:type" content="image/webp">
    <meta property="og:image:width" content="800">
    <meta property="og:image:height" content="454">
    <meta property="og:image:alt" content="Gedung ULBI">
    <meta name="twitter:card" content="summary_large_image">
@endpush

@section('content')
    <div class="home-page">
        <section class="home-hero home-hero-bg home-hero-full" aria-labelledby="judul-halaman"
            style="background-image: url('{{ asset('assets/ulbi/gedung-ulbi.webp') }}');">
            <div class="home-hero-copy">
                @auth('mahasiswa')
                    <p class="home-welcome">
                        Selamat datang, <strong>{{ auth('mahasiswa')->user()->namaPanggilan() }}</strong>
                    </p>
                @endauth
                <span class="eyebrow" aria-label="Halo! tangan melambai">Halo! 👋</span>
                <h1 id="judul-halaman">{{ $useCatalog ? 'Cari ruangan dan sarana kampus' : 'Cek ketersediaan ruang dan sarana' }}</h1>
                <p>
                    Temukan ruangan sesuai jumlah peserta dan fasilitas yang kamu butuhkan.
                    Tambahkan sarana seperti mikrofon dan kursi dalam satu pengajuan.
                </p>
                <div class="hero-actions home-hero-actions">
                    <a class="btn btn-primary" href="#cari-ruangan">Cari ruangan</a>
                    <a class="btn btn-outline-primary" href="{{ route('borrowings.create') }}">Ajukan peminjaman</a>
                </div>
            </div>

            <div class="campus-collage" role="group" aria-label="Foto kampus Universitas Logistik &amp; Bisnis Internasional">
                <figure class="campus-photo-card campus-p1">
                    <img src="{{ asset('assets/ulbi/gedung-pendidikan-800.webp') }}"
                        srcset="{{ asset('assets/ulbi/gedung-pendidikan-800.webp') }} 800w, {{ asset('assets/ulbi/gedung-pendidikan-1600.webp') }} 1600w"
                        sizes="(max-width: 575.98px) 60vw, (max-width: 991.98px) 56vw, 28vw"
                        width="800" height="450" alt="Gedung Pendidikan ULBI"
                        loading="eager" fetchpriority="high" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p2">
                    <img src="{{ asset('assets/ulbi/auditorium-800.webp') }}"
                        srcset="{{ asset('assets/ulbi/auditorium-800.webp') }} 800w, {{ asset('assets/ulbi/auditorium-1600.webp') }} 1600w"
                        sizes="(max-width: 575.98px) 56vw, (max-width: 991.98px) 53vw, 27vw"
                        width="800" height="450" alt="Auditorium ULBI"
                        loading="lazy" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p3">
                    <img src="{{ asset('assets/ulbi/perpustakaan-800.webp') }}"
                        srcset="{{ asset('assets/ulbi/perpustakaan-800.webp') }} 800w, {{ asset('assets/ulbi/perpustakaan-1600.webp') }} 1600w"
                        sizes="(max-width: 575.98px) 54vw, (max-width: 991.98px) 50vw, 25vw"
                        width="800" height="450" alt="Perpustakaan ULBI"
                        loading="lazy" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p4">
                    <img src="{{ asset('assets/ulbi/lapang-tenis-800.webp') }}"
                        srcset="{{ asset('assets/ulbi/lapang-tenis-800.webp') }} 800w, {{ asset('assets/ulbi/lapang-tenis-1600.webp') }} 1600w"
                        sizes="(max-width: 575.98px) 56vw, (max-width: 991.98px) 53vw, 27vw"
                        width="800" height="450" alt="Lapangan tenis ULBI"
                        loading="lazy" decoding="async">
                </figure>
            </div>
        </section>

        <div class="home-below">
            <div class="home-decor" aria-hidden="true">
                <svg class="home-decor-paths" viewBox="0 0 1440 1600" preserveAspectRatio="none" fill="none" focusable="false">
                    <path d="M-40 400 C 240 280 420 560 720 470 S 1180 300 1480 420"
                        stroke="rgba(31, 53, 115, .42)" stroke-width="1.8" stroke-linecap="round"
                        stroke-dasharray="1 13" vector-effect="non-scaling-stroke" />
                    <path d="M-40 980 C 260 1120 460 820 760 930 S 1200 1080 1480 960"
                        stroke="rgba(232, 86, 44, .40)" stroke-width="1.8" stroke-linecap="round"
                        stroke-dasharray="10 14" vector-effect="non-scaling-stroke" />
                    <path d="M-40 1410 C 260 1310 460 1500 760 1420 S 1220 1320 1480 1430"
                        stroke="rgba(31, 53, 115, .26)" stroke-width="1.6" vector-effect="non-scaling-stroke" />
                </svg>

                <span class="home-decor-item home-decor-ring home-decor-ring--a"></span>
                <span class="home-decor-item home-decor-ring home-decor-ring--orange home-decor-ring--b"></span>
                <span class="home-decor-item home-decor-ring home-decor-ring--mid"></span>
                <span class="home-decor-item home-decor-arc home-decor-arc--a"></span>
                <span class="home-decor-item home-decor-arc home-decor-arc--b"></span>
                <span class="home-decor-item home-decor-diamond"></span>
                <span class="home-decor-item home-decor-blob home-decor-blob--blue"></span>
                <span class="home-decor-item home-decor-blob home-decor-blob--orange"></span>
                <span class="home-decor-item home-decor-dots home-decor-dots--blue"></span>
                <span class="home-decor-item home-decor-dots home-decor-dots--orange"></span>
                <span class="home-decor-item home-decor-pill home-decor-pill--blue"></span>
                <span class="home-decor-item home-decor-pill home-decor-pill--orange"></span>

                <span class="home-decor-item home-decor-plus home-decor-plus--a"></span>
                <span class="home-decor-item home-decor-plus home-decor-plus--b"></span>
                <span class="home-decor-item home-decor-plus home-decor-plus--c"></span>
                <span class="home-decor-item home-decor-plus home-decor-plus--d"></span>
            </div>

            <div class="container-xl home-page-inner">
                <nav class="home-quick" aria-label="Akses cepat">
                    <a class="feature-card" href="{{ route('rooms.index') }}">
                        <span class="feature-icon" aria-hidden="true">R</span>
                        <span class="feature-copy">
                            <strong>Katalog ruangan</strong>
                            <small>Cari ruang berdasarkan gedung, kapasitas, fasilitas, dan pengelola.</small>
                        </span>
                    </a>
                    <a class="feature-card" href="{{ route('equipment.index') }}">
                        <span class="feature-icon" aria-hidden="true">S</span>
                        <span class="feature-copy">
                            <strong>Katalog sarana</strong>
                            <small>Lihat stok mikrofon, kursi, dan perlengkapan kegiatan.</small>
                        </span>
                    </a>
                    <a class="feature-card" href="{{ route('availability') }}">
                        <span class="feature-icon" aria-hidden="true">J</span>
                        <span class="feature-copy">
                            <strong>Jadwal &amp; stok</strong>
                            <small>Pantau jadwal ruangan dan ketersediaan sarana.</small>
                        </span>
                    </a>
                    @auth('mahasiswa')
                        <a class="feature-card" href="{{ route('borrowings.index') }}">
                            <span class="feature-icon" aria-hidden="true">P</span>
                            <span class="feature-copy">
                                <strong>Pengajuan saya</strong>
                                <small>Pantau status pengajuan ruangan dan sarana milikmu.</small>
                            </span>
                        </a>
                    @endauth
                </nav>

                @if ($latestBorrowing)
                    <section class="home-latest-request" aria-labelledby="pengajuan-terakhir">
                        <header class="availability-heading home-section-heading">
                            <div>
                                <span class="eyebrow">Akun mahasiswa</span>
                                <h2 id="pengajuan-terakhir">Pengajuan terakhir</h2>
                            </div>
                            <a class="back-link" href="{{ route('borrowings.index') }}">Lihat semua pengajuan</a>
                        </header>
                        <article class="latest-request-card">
                            <div class="latest-request-body">
                                <span class="request-reference">{{ $latestBorrowing->number() }}</span>
                                <h3 class="asset-name">
                                    <a class="room-detail-link" href="{{ route('borrowings.show', $latestBorrowing) }}">{{ $latestBorrowing->event_name }}</a>
                                </h3>
                                <p class="asset-detail mb-0">
                                    {{ $latestBorrowing->tanggal->locale('id')->translatedFormat('j F Y') }} ·
                                    {{ substr($latestBorrowing->jam_mulai, 0, 5) }}–{{ substr($latestBorrowing->jam_selesai, 0, 5) }} WIB
                                    · {{ $latestBorrowing->room?->nama_ruangan ?? 'Tanpa ruangan' }}
                                </p>
                            </div>
                            @php($latestStatusClass = match ($latestBorrowing->status) {
                                'disetujui', 'sedang_dipinjam' => 'status-available',
                                'ditolak', 'dibatalkan' => 'status-conflict',
                                default => 'status-low',
                            })
                            <span class="asset-status {{ $latestStatusClass }}">{{ $latestBorrowing->statusLabel() }}</span>
                        </article>
                    </section>
                @endif

                <section class="home-steps" aria-labelledby="cara-kerja">
                    <div class="home-section-heading">
                        <span class="eyebrow">Panduan singkat</span>
                        <h2 id="cara-kerja">Cara meminjam</h2>
                    </div>
                    <ol class="home-step-list" aria-label="Empat langkah singkat cara meminjam">
                        <li>
                            <strong>Cari waktu &amp; ruang</strong>
                            <span>Tentukan tanggal, jam, jumlah peserta, dan fasilitas, lalu lihat rekomendasi ruangan yang tersedia.</span>
                        </li>
                        <li>
                            <strong>Pilih ruang &amp; sarana</strong>
                            <span>Buka detail ruangan, lalu pilih sarana tambahan seperti mikrofon atau kursi bila perlu.</span>
                        </li>
                        <li>
                            <strong>Masuk &amp; kirim pengajuan</strong>
                            <span>Lengkapi formulir peminjaman dengan akun mahasiswa, lampirkan surat bila diperlukan, lalu kirim.</span>
                        </li>
                        <li>
                            <strong>Tunggu persetujuan</strong>
                            <span>Pantau status pengajuan dan jadwal peminjaman di menu <em>Pengajuan saya</em>.</span>
                        </li>
                    </ol>
                </section>

                <section class="availability home-availability" aria-labelledby="jadwal-stok">
                    <header class="availability-heading home-section-heading">
                        <div>
                            <span class="eyebrow">Ketersediaan</span>
                            <h2 id="jadwal-stok" tabindex="-1">Temukan ruangan</h2>
                        </div>
                        <a class="home-schedule-cta" href="{{ route('availability', request()->has('tanggal') ? ['tanggal' => $selectedDate->toDateString()] : []) }}">
                            <span class="home-schedule-cta-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                    <rect x="3" y="5" width="18" height="16" rx="3"></rect>
                                    <path d="M8 3v4M16 3v4M3 10h18"></path>
                                    <path d="M8 14h3M8 17h5"></path>
                                </svg>
                            </span>
                            <span class="home-schedule-cta-text">
                                <span class="home-schedule-cta-label">Lihat jadwal &amp; stok</span>
                                <span class="home-schedule-cta-hint">Ketersediaan ruang &amp; sarana</span>
                            </span>
                            <span class="home-schedule-cta-arrow" aria-hidden="true">→</span>
                        </a>
                    </header>

                    <div class="home-availability-stack" aria-label="Alur cari ruangan">
                        @include('partials.room-calendar')
                        @include('partials.room-search')
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
