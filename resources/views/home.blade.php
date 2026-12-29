@extends('layouts.app')

@section('title', 'Beranda | Sistem Aset ULBI')

@push('head')
    <link rel="preload" as="image" href="{{ asset('assets/ulbi/gedung-ulbi.webp') }}" fetchpriority="high">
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

        <div class="container-xl home-page-inner">
        <section class="home-steps" aria-labelledby="cara-kerja">
            <div class="home-section-heading">
                <span class="eyebrow">Panduan singkat</span>
                <h2 id="cara-kerja">Cara meminjam</h2>
            </div>
            <ol class="home-step-list" aria-label="Tiga langkah singkat cara meminjam">
                <li>
                    <strong>Pilih tanggal &amp; jam</strong>
                    <span>Tentukan waktu kegiatan, jumlah peserta, dan fasilitas yang diperlukan.</span>
                </li>
                <li>
                    <strong>Cari rekomendasi</strong>
                    <span>Bandingkan jam kosong, kapasitas, dan fasilitas ruangan.</span>
                </li>
                <li>
                    <strong>Pilih ruang &amp; sarana</strong>
                    <span>Lengkapi formulir dan pilih sarana tambahan untuk kegiatan yang sama.</span>
                </li>
            </ol>
        </section>

        <section class="availability home-availability" aria-labelledby="jadwal-stok">
            <header class="availability-heading home-section-heading">
                <div>
                    <span class="eyebrow">Ketersediaan</span>
                    <h2 id="jadwal-stok" tabindex="-1">Temukan ruangan</h2>
                </div>
                <a class="back-link" href="{{ route('availability', request()->has('tanggal') ? ['tanggal' => $selectedDate->toDateString()] : []) }}">Lihat jadwal &amp; stok</a>
            </header>

            <div class="home-availability-stack" aria-label="Alur cari ruangan">
                @include('partials.room-calendar')
                @include('partials.room-search')
            </div>
        </section>
        </div>
    </div>
@endsection
