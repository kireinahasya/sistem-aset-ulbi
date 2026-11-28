@extends('layouts.app')

@section('title', 'Beranda | Sistem Aset ULBI')

@section('content')
    <div class="home-page">
        <section class="home-hero home-hero-bg home-hero-full" aria-labelledby="judul-halaman"
            style="background-image: url('{{ asset('assets/ulbi/gedung-ulbi.webp') }}');">
            <div class="home-hero-copy">
                <span class="eyebrow" aria-label="Halo! tangan melambai">Halo! 👋</span>
                <h1 id="judul-halaman">Cek ketersediaan ruang dan sarana</h1>
                <p>
                    Cari ruangan sesuai jadwal, kapasitas, dan fasilitas, lalu tambahkan sarana tambahan
                    dalam satu pengajuan. Untuk mahasiswa UKM, organisasi, dan kegiatan kampus.
                </p>
                <div class="hero-actions home-hero-actions">
                    <a class="btn btn-primary" href="#cari-ruangan">Cari ruangan</a>
                    <a class="btn btn-outline-primary" href="{{ route('borrowings.create') }}">Ajukan peminjaman</a>
                </div>
            </div>

            <div class="campus-collage" aria-label="Foto kampus Universitas Logistik &amp; Bisnis Internasional">
                <figure class="campus-photo-card campus-p1">
                    <img src="{{ asset('assets/ulbi/gedung-pendidikan.png') }}"
                        alt="Gedung Pendidikan ULBI" loading="eager" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p2">
                    <img src="{{ asset('assets/ulbi/auditorium.png') }}"
                        alt="Auditorium ULBI" loading="lazy" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p3">
                    <img src="{{ asset('assets/ulbi/perpustakaan.png') }}"
                        alt="Perpustakaan ULBI" loading="lazy" decoding="async">
                </figure>
                <figure class="campus-photo-card campus-p4">
                    <img src="{{ asset('assets/ulbi/lapang-tenis.png') }}"
                        alt="Lapangan tenis ULBI" loading="lazy" decoding="async">
                </figure>
            </div>
        </section>

        <div class="container-xl home-page-inner">
        <nav class="home-quick" aria-label="Akses cepat sistem aset">
            <a class="feature-card" href="{{ route('rooms.index') }}">
                <span class="feature-icon" aria-hidden="true">R</span>
                <span class="feature-copy">
                    <strong>Katalog ruangan</strong>
                    <small>Cari ruang, kapasitas, fasilitas, dan jadwal.</small>
                </span>
            </a>
            <a class="feature-card" href="{{ route('equipment.index') }}">
                <span class="feature-icon" aria-hidden="true">S</span>
                <span class="feature-copy">
                    <strong>Sarana tambahan</strong>
                    <small>Lihat perlengkapan dan stok yang bisa dipinjam.</small>
                </span>
            </a>
            <a class="feature-card" href="{{ route('borrowings.create') }}">
                <span class="feature-icon" aria-hidden="true">P</span>
                <span class="feature-copy">
                    <strong>Peminjaman</strong>
                    <small>Ajukan ruang &amp; sarana dalam satu formulir.</small>
                </span>
            </a>
            <a class="feature-card" href="{{ route('availability') }}">
                <span class="feature-icon" aria-hidden="true">K</span>
                <span class="feature-copy">
                    <strong>Jadwal &amp; stok</strong>
                    <small>Cek konflik jadwal dan ketersediaan sarana.</small>
                </span>
            </a>
        </nav>

        <section class="availability home-availability" aria-labelledby="jadwal-stok">
            <header class="availability-heading home-section-heading">
                <div>
                    <span class="eyebrow">Ketersediaan</span>
                    <h2 id="jadwal-stok" tabindex="-1">Temukan ruangan</h2>
                </div>
                <a class="back-link" href="{{ route('availability') }}">Lihat jadwal &amp; stok</a>
            </header>

            <div class="row g-4 home-availability-grid">
                <div class="col-lg-7">
                    @include('partials.room-calendar')
                </div>
                <div class="col-lg-5">
                    @include('partials.room-search')
                </div>
            </div>
        </section>

        <section class="home-steps" aria-labelledby="cara-kerja">
            <div class="home-section-heading">
                <span class="eyebrow">Panduan singkat</span>
                <h2 id="cara-kerja">Cara meminjam</h2>
            </div>
            <ol class="home-step-list">
                <li>
                    <strong>1. Pilih waktu</strong>
                    <span>Tentukan tanggal, jam, jumlah peserta, dan fasilitas.</span>
                </li>
                <li>
                    <strong>2. Cek stok</strong>
                    <span>Gunakan rekomendasi ruangan dan katalog sarana.</span>
                </li>
                <li>
                    <strong>3. Ajukan</strong>
                    <span>Lengkapi formulir peminjaman dalam satu pengajuan.</span>
                </li>
            </ol>
        </section>
        </div>
    </div>
@endsection
